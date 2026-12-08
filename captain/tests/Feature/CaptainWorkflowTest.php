<?php

use App\Models\GroupMembership;
use App\Models\InventoryItem;
use App\Models\PaperChapter;
use App\Models\PublicPublication;
use App\Models\ResearchGroup;
use App\Models\Task;
use App\Models\TitleProposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('researcher can register, create a group, generate AI proposals, approve verdict, and scaffold paper sheet', function () {
    $response = $this->post(route('register.submit'), [
        'first_name' => 'Alexa',
        'middle_name' => 'Cruz',
        'last_name' => 'Rivera',
        'email' => 'alexa.test@captain.edu',
        'academic_status' => 'Undergraduate',
        'school' => 'WMSU',
        'major_field' => 'Marine Biology',
        'onboarding_choice' => 'researcher',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('dashboard'));
    $user = User::where('email', 'alexa.test@captain.edu')->firstOrFail();
    expect($user->displayFirstName())->toBe('Alexa');

    // Phase 1: Create Group
    $this->actingAs($user)->post(route('groups.store'), [
        'name' => 'Sinunuc Biodiversity Team',
        'subject' => 'Thesis I',
        'department' => 'College of Science',
        'theme' => 'Fish Species Abundance',
    ])->assertRedirect();

    $group = ResearchGroup::firstOrFail();
    expect($group->phase)->toBe('proposal')
        ->and($user->isLeaderOf($group))->toBeTrue();

    // Phase 1: AI Title Proposals
    $this->actingAs($user)
        ->post(route('proposals.generate_ai', $group), ['focus_prompt' => 'Barangay Sinunuc Fish Species'])
        ->assertRedirect();

    expect($group->titleProposals()->count())->toBe(3);
    $selectedProposal = TitleProposal::where('group_id', $group->id)->firstOrFail();

    // Phase 2: Post-Proposal Verdict Gate -> Approved with Revisions
    $this->actingAs($user)->post(route('proposals.verdict', $group), [
        'verdict' => 'approved_with_revisions',
        'proposal_id' => $selectedProposal->id,
        'revised_title' => 'The Abundance of Fish Species in Barangay Sinunuc Zamboanga City',
        'objectives' => 'Quantify species richness across nearshore stations.',
    ])->assertRedirect(route('groups.show', $group));

    $group->refresh();
    expect($group->phase)->toBe('setup')
        ->and($group->title)->toBe('The Abundance of Fish Species in Barangay Sinunuc Zamboanga City');

    // Phase 3: Initial Setup -> Scaffolds Chapters 1-5 & v0.1 Snapshot
    $this->actingAs($user)->post(route('groups.complete_setup', $group), [
        'paper_format' => 'thesis_5_chapter',
        'citation_style' => 'APA',
    ])->assertRedirect(route('sheet.editor', ['group' => $group->id]));

    $group->refresh();
    expect($group->phase)->toBe('active')
        ->and($group->chapters()->count())->toBeGreaterThanOrEqual(6)
        ->and($group->versions()->count())->toBe(1);
});

test('conflict of interest prevents assigning group member or leader as adviser and prevents leader leaving without transfer', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $adviser = User::factory()->create(['academic_status' => 'Faculty']);

    $group = ResearchGroup::factory()->create(['created_by' => $leader->id, 'phase' => 'active']);
    GroupMembership::create(['group_id' => $group->id, 'user_id' => $leader->id, 'role' => 'leader']);
    GroupMembership::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => 'member']);

    // Cannot assign existing member as adviser
    $this->actingAs($leader)
        ->post(route('groups.settings.assign_adviser', $group), ['adviser_email' => $member->email])
        ->assertSessionHasErrors('adviser_email');

    // Valid external adviser succeeds
    $this->actingAs($leader)
        ->post(route('groups.settings.assign_adviser', $group), ['adviser_email' => $adviser->email])
        ->assertSessionHasNoErrors();

    expect($adviser->isAdviserOf($group))->toBeTrue();

    // Assigned adviser cannot join as researcher via invite code
    $this->actingAs($adviser)
        ->post(route('groups.join.code'), ['invite_code' => $group->invite_code])
        ->assertSessionHasErrors('invite_code');

    // Leader cannot leave group while members remain without transferring leadership
    $this->actingAs($leader)
        ->post(route('groups.settings.leave', $group))
        ->assertSessionHasErrors('governance');

    // Transfer leadership to member, then former leader can leave
    $this->actingAs($leader)
        ->post(route('groups.settings.transfer_leadership', $group), ['new_leader_id' => $member->id])
        ->assertSessionHasNoErrors();

    expect($member->fresh()->isLeaderOf($group))->toBeTrue();
});

test('paper sheet tracks paragraph authorship, enforces version permissions, and compiles a valid docx archive', function () {
    $leader = User::factory()->create(['first_name' => 'Alexa', 'last_name' => 'Rivera']);
    $member = User::factory()->create(['first_name' => 'Marco', 'last_name' => 'Mendoza']);
    $group = ResearchGroup::factory()->create([
        'created_by' => $leader->id,
        'phase' => 'active',
        'citation_style' => 'APA',
    ]);

    GroupMembership::create(['group_id' => $group->id, 'user_id' => $leader->id, 'role' => 'leader']);
    GroupMembership::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => 'member']);

    $chapter = PaperChapter::create([
        'group_id' => $group->id,
        'title' => 'Chapter 1: Introduction',
        'order_index' => 0,
        'content_html' => '<p>Initial paragraph drafted by Alexa.</p>',
        'content_json' => [[
            'id' => 'blk_1',
            'type' => 'p',
            'html' => '<p>Initial paragraph drafted by Alexa.</p>',
            'text' => 'Initial paragraph drafted by Alexa.',
            'word_count' => 5,
            'author_id' => $leader->id,
            'author_name' => $leader->name,
        ]],
        'word_count' => 5,
        'last_edited_by' => $leader->id,
    ]);

    // Member adds a second paragraph; Alexa's attribution on paragraph 1 persists while Marco owns paragraph 2
    $this->actingAs($member)->putJson(route('sheet.chapters.update', [$group, $chapter]), [
        'title' => 'Chapter 1: Introduction',
        'content_html' => '<p>Initial paragraph drafted by Alexa.</p><p>Second paragraph contributed by Marco (Santos, 2025).</p>',
    ])->assertOk()->assertJsonPath('saved', true);

    $blocks = $chapter->fresh()->content_json;
    expect($blocks)->toHaveCount(2)
        ->and($blocks[0]['author_id'])->toBe($leader->id)
        ->and($blocks[1]['author_id'])->toBe($member->id);

    // Member cannot directly save snapshot (403), must request save version
    $this->actingAs($member)
        ->post(route('versions.store', $group), ['commit_message' => 'Unauthorized direct save'])
        ->assertForbidden();

    $this->actingAs($member)
        ->post(route('versions.request', $group), ['note' => 'Added second paragraph'])
        ->assertRedirect();

    $vReq = $group->versionRequests()->firstOrFail();
    $this->actingAs($leader)
        ->post(route('versions.handle_request', [$group, $vReq]), ['decision' => 'approved'])
        ->assertRedirect();

    expect($group->versions()->count())->toBe(1);

    // Add RRL item & export .docx
    InventoryItem::create([
        'group_id' => $group->id,
        'type' => 'rrl_pdf',
        'title' => 'Coastal Reef Dynamics',
        'citation_metadata_json' => ['authors' => 'Santos, E.', 'year' => '2025', 'journal' => 'Marine Journal'],
        'uploaded_by' => $leader->id,
    ]);

    $exportResponse = $this->actingAs($leader)->get(route('sheet.export_docx', $group));
    $exportResponse->assertOk();
    expect($exportResponse->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.wordprocessingml.document');
});

test('member task requires leader approval and adviser confirmation publishes to public feed for admin verification', function () {
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $adviser = User::factory()->create(['academic_status' => 'Faculty']);
    $admin = User::factory()->systemAdmin()->create();

    $group = ResearchGroup::factory()->create(['created_by' => $leader->id, 'phase' => 'active']);
    GroupMembership::create(['group_id' => $group->id, 'user_id' => $leader->id, 'role' => 'leader']);
    GroupMembership::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => 'member']);
    GroupMembership::create(['group_id' => $group->id, 'user_id' => $adviser->id, 'role' => 'adviser']);

    // Member assigns task -> enters pending_leader
    $this->actingAs($member)->post(route('tasks.store', $group), [
        'title' => 'Validate Survey Tally',
        'assigned_to' => $leader->id,
    ])->assertRedirect();

    $task = Task::firstOrFail();
    expect($task->approval_status)->toBe('pending_leader');

    // Leader confirms task
    $this->actingAs($leader)
        ->post(route('tasks.approval', [$group, $task]), ['decision' => 'approved'])
        ->assertRedirect();

    expect($task->fresh()->approval_status)->toBe('approved');

    // Adviser confirms Final Defense Evaluation -> Publishes to Public Feed
    $this->actingAs($adviser)->post(route('groups.confirm_defense', $group), [
        'published_title' => 'Validated Coastal Research Manuscript',
        'abstract' => 'Comprehensive empirical abstract of the defended thesis.',
        'keywords_text' => 'ecology, fisheries',
        'defense_grade' => 'Passed with Distinction',
        'adviser_remarks' => 'Approved for public archiving.',
    ])->assertRedirect();

    $pub = PublicPublication::where('group_id', $group->id)->firstOrFail();
    expect($group->fresh()->phase)->toBe('published')
        ->and($pub->is_verified)->toBeFalse();

    // System Admin verifies external indexing -> Issues System Admin Verified Tag
    $this->actingAs($admin)->post(route('explore.verify', $pub), [
        'google_scholar' => 'https://scholar.google.com/citations?user=test',
        'doi' => '10.5281/zenodo.99999',
    ])->assertRedirect();

    expect($pub->fresh()->is_verified)->toBeTrue();
});
