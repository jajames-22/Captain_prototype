<?php

namespace Database\Seeders;

use App\Models\ChapterComment;
use App\Models\ChatMessage;
use App\Models\GroupMembership;
use App\Models\InclusionRequest;
use App\Models\InventoryItem;
use App\Models\PaperChapter;
use App\Models\PaperVersion;
use App\Models\PublicPublication;
use App\Models\ResearchGroup;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\Task;
use App\Models\TestingLog;
use App\Models\TitleProposal;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\VersionRequest;
use App\Services\PaperStructureService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the Captain application's demo research ecosystem.
     */
    public function run(): void
    {
        $structure = new PaperStructureService;
        $password = Hash::make('password');

        $alexa = User::updateOrCreate(
            ['email' => 'alexa@captain.edu'],
            [
                'first_name' => 'Alexa',
                'middle_name' => 'Cruz',
                'last_name' => 'Rivera',
                'academic_status' => 'Undergraduate',
                'schools' => ['Western Mindanao State University'],
                'major_field' => 'BS Marine Biology',
                'bio' => 'Lead student researcher investigating coastal fish biodiversity and artisanal fisheries in Zamboanga City.',
                'credentials' => [
                    'titles' => ['DOST-SEI Undergraduate Scholar'],
                    'certifications' => ['Scientific Coastal Sampling Certified'],
                    'orcid' => 'https://orcid.org/0000-0002-1825-0097',
                    'google_scholar' => null,
                    'researchgate' => null,
                ],
                'active_context' => 'researcher',
                'password' => $password,
            ]
        );

        $marco = User::updateOrCreate(
            ['email' => 'marco@captain.edu'],
            [
                'first_name' => 'Marco',
                'middle_name' => 'Diaz',
                'last_name' => 'Mendoza',
                'academic_status' => 'Undergraduate',
                'schools' => ['Western Mindanao State University'],
                'major_field' => 'BS Marine Biology',
                'bio' => 'Co-researcher focused on quantitative biometric tallying and RRL synthesis.',
                'active_context' => 'researcher',
                'password' => $password,
            ]
        );

        $jessa = User::updateOrCreate(
            ['email' => 'jessa@captain.edu'],
            [
                'first_name' => 'Jessa',
                'last_name' => 'Lim',
                'academic_status' => 'Undergraduate',
                'schools' => ['Western Mindanao State University'],
                'major_field' => 'BS Statistics',
                'bio' => 'Undergraduate biostatistics collaborator.',
                'active_context' => 'researcher',
                'password' => $password,
            ]
        );

        $adviser = User::updateOrCreate(
            ['email' => 'adviser@captain.edu'],
            [
                'first_name' => 'Dr. Elena',
                'last_name' => 'Santos',
                'academic_status' => 'Faculty',
                'schools' => ['Western Mindanao State University', 'UP Diliman Marine Science Institute'],
                'major_field' => 'Marine Ecology & Fisheries Management',
                'bio' => 'Associate Professor and Thesis Adviser supervising coastal biodiversity and ecological modeling groups.',
                'credentials' => [
                    'titles' => ['PhD Marine Science', 'MSc Biology'],
                    'certifications' => ['National Research Council Member'],
                    'orcid' => 'https://orcid.org/0000-0001-5109-3700',
                    'google_scholar' => 'https://scholar.google.com',
                    'researchgate' => 'https://www.researchgate.net',
                ],
                'active_context' => 'adviser',
                'password' => $password,
            ]
        );

        $admin = User::updateOrCreate(
            ['email' => 'admin@captain.edu'],
            [
                'first_name' => 'Admin',
                'last_name' => 'Reyes',
                'academic_status' => 'Faculty',
                'schools' => ['Captain Research Network'],
                'major_field' => 'Research Repository Administration',
                'active_context' => 'researcher',
                'is_system_admin' => true,
                'password' => $password,
            ]
        );

        // 1. Primary Active Group matching UI Sample 2 ("The Abundance of Fish Species in Barangay Sinunuc Zamboanga City")
        $fishGroup = ResearchGroup::updateOrCreate(
            ['invite_code' => 'CPT-SINUN1'],
            [
                'name' => 'Sinunuc Coastal Biodiversity Group',
                'title' => 'The Abundance of Fish Species in Barangay Sinunuc Zamboanga City',
                'subject' => 'Thesis II — Marine Ecology',
                'department' => 'College of Science and Mathematics',
                'theme' => 'Coastal Biodiversity & Sustainable Artisanal Fisheries',
                'objectives' => '1. Quantify species richness and relative abundance across intertidal and nearshore zones of Barangay Sinunuc. 2. Correlate physicochemical water parameters with dominant reef-associated families. 3. Formulate community co-management recommendations.',
                'phase' => 'active',
                'proposal_date' => now()->subDays(30),
                'defense_date' => now()->addDays(21),
                'paper_format' => 'thesis_5_chapter',
                'citation_style' => 'APA',
                'is_open_for_inclusion' => true,
                'created_by' => $alexa->id,
            ]
        );

        GroupMembership::updateOrCreate(
            ['group_id' => $fishGroup->id, 'user_id' => $alexa->id],
            ['role' => 'leader', 'joined_at' => now()->subDays(35), 'last_seen_at' => now()]
        );
        GroupMembership::updateOrCreate(
            ['group_id' => $fishGroup->id, 'user_id' => $marco->id],
            ['role' => 'member', 'joined_at' => now()->subDays(33), 'last_seen_at' => now()->subMinutes(4)]
        );
        GroupMembership::updateOrCreate(
            ['group_id' => $fishGroup->id, 'user_id' => $adviser->id],
            ['role' => 'adviser', 'joined_at' => now()->subDays(30)]
        );

        $alexa->update(['active_group_id' => $fishGroup->id]);
        $marco->update(['active_group_id' => $fishGroup->id]);
        $structure->initializeDefaultChannels($fishGroup);

        if ($fishGroup->chapters()->doesntExist()) {
            $ch1Html = '<p>Nearshore marine ecosystems along the western coast of Zamboanga City support diverse reef-associated ichthyofauna and sustain local municipal fisherfolk livelihoods (Dela Cruz &amp; Santos, 2025). Barangay Sinunuc features mixed seagrass-coral substrates experiencing shifting anthropogenic pressures and seasonal monsoon variability.</p>'
                .'<p>This investigation establishes empirical baseline indices of species richness, Shannon-Wiener diversity, and catch-per-unit-effort across three stratified transects in Barangay Sinunuc to guide barangay-level marine sanctuary stewardship.</p>';
            $ch1 = PaperChapter::create([
                'group_id' => $fishGroup->id,
                'title' => 'Chapter 1: The Problem and Its Background',
                'order_index' => 0,
                'content_html' => $ch1Html,
                'content_json' => $structure->syncAttributedBlocks($ch1Html, [], $alexa),
                'word_count' => str_word_count(strip_tags($ch1Html)),
                'last_edited_by' => $alexa->id,
            ]);

            $ch2Html = '<p>Prior taxonomic assessments across the Zamboanga Peninsula documented strong dominance of Pomacentridae, Labridae, and Siganidae in shallow fringing reefs (Villanueva et al., 2024). Habitat complexity and dissolved oxygen levels consistently emerge as primary predictors of juvenile fish recruitment.</p>'
                .'<p>Recent participatory coastal studies further demonstrate that integrating fisherfolk ecological knowledge with standardized belt-transect censuses improves seasonal abundance accuracy in Mindanao coastal barangays (Dela Cruz &amp; Santos, 2025).</p>';
            $ch2 = PaperChapter::create([
                'group_id' => $fishGroup->id,
                'title' => 'Chapter 2: Review of Related Literature and Studies',
                'order_index' => 1,
                'content_html' => $ch2Html,
                'content_json' => $structure->syncAttributedBlocks($ch2Html, [], $marco),
                'word_count' => str_word_count(strip_tags($ch2Html)),
                'last_edited_by' => $marco->id,
            ]);

            $ch3Html = '<p>A descriptive-quantitative field design was conducted across three 50-meter belt transects in Barangay Sinunuc during morning neap-tide windows. Underwater visual census counts were paired with structured fisherfolk respondent questionnaires (N = 30) and in-situ refractometer/DO meter readings.</p>'
                .'<table><caption>Table 3.1: Stratified Sampling Stations in Barangay Sinunuc</caption><thead><tr><th>Station</th><th>Substrate Profile</th><th>Mean Depth (m)</th></tr></thead><tbody><tr><td>Station A (East Reef)</td><td>Fringing Coral / Rubble</td><td>4.2 m</td></tr><tr><td>Station B (Central Seagrass)</td><td>Enhalus-Thalassia Bed</td><td>2.5 m</td></tr><tr><td>Station C (West Sanctuary Edge)</td><td>Mixed Coral-Sand Slope</td><td>5.8 m</td></tr></tbody></table>';
            PaperChapter::create([
                'group_id' => $fishGroup->id,
                'title' => 'Chapter 3: Research Methodology',
                'order_index' => 2,
                'content_html' => $ch3Html,
                'content_json' => $structure->syncAttributedBlocks($ch3Html, [], $alexa),
                'word_count' => str_word_count(strip_tags($ch3Html)),
                'last_edited_by' => $alexa->id,
            ]);

            $ch4Html = '<p>Preliminary censuses recorded 1,148 individual specimens spanning 28 species and 14 families. Siganus canaliculatus and Chromis viridis exhibited the highest relative abundance at Station C (41.2% combined share), aligning with higher live hard-coral cover.</p>';
            PaperChapter::create([
                'group_id' => $fishGroup->id,
                'title' => 'Chapter 4: Presentation, Analysis, and Interpretation of Data',
                'order_index' => 3,
                'content_html' => $ch4Html,
                'content_json' => $structure->syncAttributedBlocks($ch4Html, [], $alexa),
                'word_count' => str_word_count(strip_tags($ch4Html)),
                'last_edited_by' => $alexa->id,
            ]);

            $ch5Html = '<p>Drafting conclusions and barangay ordinance recommendations pending final respondent questionnaire synthesis.</p>';
            PaperChapter::create([
                'group_id' => $fishGroup->id,
                'title' => 'Chapter 5: Summary, Conclusions, and Recommendations',
                'order_index' => 4,
                'content_html' => $ch5Html,
                'content_json' => $structure->syncAttributedBlocks($ch5Html, [], $marco),
                'word_count' => str_word_count(strip_tags($ch5Html)),
                'last_edited_by' => $marco->id,
            ]);

            ChapterComment::create([
                'chapter_id' => $ch2->id,
                'user_id' => $adviser->id,
                'type' => 'adviser_review',
                'body' => 'Strong synthesis of regional Mindanao reef studies. Please add one paragraph contrasting wet vs. dry monsoon catch rates before final defense.',
            ]);

            InventoryItem::create([
                'group_id' => $fishGroup->id,
                'type' => 'rrl_pdf',
                'title' => 'Nearshore Ichthyofauna Diversity and Artisanal Catch Dynamics in Western Mindanao',
                'caption' => 'Primary regional benchmark study on Zamboanga coastal fish assemblages.',
                'citation_metadata_json' => [
                    'authors' => 'Dela Cruz, R. M., & Santos, E. V.',
                    'year' => '2025',
                    'journal' => 'Philippine Journal of Marine Science',
                    'volume' => '18',
                    'issue' => '2',
                    'pages' => '45-62',
                    'doi' => '10.5281/pjms.2025.1802',
                ],
                'uploaded_by' => $alexa->id,
            ]);

            InventoryItem::create([
                'group_id' => $fishGroup->id,
                'type' => 'rrl_pdf',
                'title' => 'Coral-Seagrass Connectivity and Juvenile Reef Fish Recruitment in Zamboanga Peninsula',
                'caption' => 'Supports Station B & C substrate comparison.',
                'citation_metadata_json' => [
                    'authors' => 'Villanueva, K. L., Ramos, P. T., & Lim, D. C.',
                    'year' => '2024',
                    'journal' => 'Asian Fisheries & Biodiversity Review',
                    'volume' => '12',
                    'issue' => '4',
                    'pages' => '201-219',
                    'doi' => '10.1016/afbr.2024.09',
                ],
                'uploaded_by' => $marco->id,
            ]);

            $survey = Survey::create([
                'group_id' => $fishGroup->id,
                'created_by' => $alexa->id,
                'title' => 'Sinunuc Artisanal Fisherfolk Ecological Perception Questionnaire',
                'description' => 'Field questionnaire for coastal fisherfolk respondents in Barangay Sinunuc.',
                'slug' => 'sinunuc-fish-2026',
                'type' => 'mixed',
                'is_active' => true,
                'schema_json' => [
                    ['id' => 'q1', 'prompt' => 'Observed abundance of juvenile reef fish near the sanctuary edge (1–5)', 'kind' => 'likert', 'options' => ['1', '2', '3', '4', '5']],
                    ['id' => 'q2', 'prompt' => 'Primary fishing gear utilized', 'kind' => 'multiple_choice', 'options' => ['Hook & Line', 'Gillnet', 'Fish Trap (Bubo)']],
                    ['id' => 'q3', 'prompt' => 'Observed seasonal shifts or habitat concerns in Sinunuc waters', 'kind' => 'text', 'options' => []],
                ],
            ]);

            SurveyResponse::create([
                'survey_id' => $survey->id,
                'respondent_name' => 'Mang Roberto',
                'respondent_role' => 'Municipal Fisherfolk (18 yrs)',
                'answers_json' => ['q1' => '4', 'q2' => 'Hook & Line', 'q3' => 'Rabbitfish (danggit) schools are denser near intact seagrass beds after the closed season.'],
                'thematic_tags' => ['seagrass-nursery', 'seasonal-recovery'],
            ]);

            SurveyResponse::create([
                'survey_id' => $survey->id,
                'respondent_name' => 'Aling Teresa',
                'respondent_role' => 'Coastal Fish Vendor & Gleaner',
                'answers_json' => ['q1' => '5', 'q2' => 'Fish Trap (Bubo)', 'q3' => 'Clearer water and more damselfish around Station C sanctuary buffer buoys.'],
                'thematic_tags' => ['sanctuary-spillover'],
            ]);

            TestingLog::create([
                'group_id' => $fishGroup->id,
                'created_by' => $alexa->id,
                'test_code' => 'TR-01',
                'feature_module' => 'Station C Belt Transect (50m)',
                'test_description' => 'Morning neap-tide underwater visual census & dissolved oxygen check',
                'expected_result' => 'DO >= 6.0 mg/L; >= 15 reef species observed',
                'actual_result' => 'DO = 6.8 mg/L; 22 species (486 individuals) tallied',
                'metric_score' => 96.50,
                'status' => 'passed',
            ]);

            Task::create([
                'group_id' => $fishGroup->id,
                'chapter_id' => $ch1->id,
                'title' => 'Finalize Chapter 1 & 3 Transect Station Tables',
                'description' => 'Completed baseline station coordinates and scope delimitations.',
                'assigned_to' => $alexa->id,
                'assigned_by' => $alexa->id,
                'approval_status' => 'approved',
                'status' => 'done',
                'completed_at' => now()->subDays(2),
            ]);

            Task::create([
                'group_id' => $fishGroup->id,
                'title' => 'Respondent Questionnaires for Sinunuc Fisherfolk',
                'description' => 'You were tasked to do the questionnaires for the respondents',
                'assigned_to' => $alexa->id,
                'assigned_by' => $alexa->id,
                'approval_status' => 'approved',
                'status' => 'in_progress',
                'due_at' => now()->addDays(5),
            ]);

            Task::create([
                'group_id' => $fishGroup->id,
                'chapter_id' => $ch2->id,
                'title' => 'Add Monsoon Comparison Paragraph in Chapter 2',
                'description' => 'Address Dr. Santos review note on wet vs. dry monsoon catch rates.',
                'assigned_to' => $marco->id,
                'assigned_by' => $marco->id,
                'approval_status' => 'pending_leader',
                'status' => 'todo',
                'due_at' => now()->addDays(4),
            ]);

            InclusionRequest::updateOrCreate(
                ['group_id' => $fishGroup->id, 'user_id' => $jessa->id],
                [
                    'requested_role' => 'member',
                    'message' => 'Hi Alexa! I would love to assist with Shannon-Wiener diversity index & ANOVA computations.',
                    'status' => 'pending',
                ]
            );

            VersionRequest::create([
                'group_id' => $fishGroup->id,
                'requested_by' => $marco->id,
                'note' => 'Updated Chapter 2 RRL citations (Villanueva et al., 2024) — ready for v1.2 checkpoint.',
                'status' => 'pending',
            ]);

            $chaptersSnapshot = $fishGroup->chapters()->get()->map(fn ($ch) => $ch->only([
                'id', 'parent_id', 'title', 'order_index', 'content_html', 'content_json', 'word_count',
            ]))->all();

            PaperVersion::create([
                'group_id' => $fishGroup->id,
                'version_label' => 'v1.0',
                'commit_message' => 'Initial Chapters 1–4 draft with Sinunuc transect station table & APA RRLs',
                'snapshot_json' => ['chapters' => $chaptersSnapshot],
                'saved_by' => $alexa->id,
            ]);

            $generalChannel = $fishGroup->chatChannels()->where('slug', 'general')->first();
            if ($generalChannel) {
                ChatMessage::create([
                    'channel_id' => $generalChannel->id,
                    'sender_id' => $marco->id,
                    'content' => 'Uploaded the Villanueva et al. (2024) RRL entry in the Library and cited it in Chapter 2!',
                ]);
                ChatMessage::create([
                    'channel_id' => $generalChannel->id,
                    'sender_id' => $alexa->id,
                    'content' => 'Awesome work Marco! I am wrapping up the respondent questionnaires for Station B & C this week.',
                ]);
            }

            // Notifications matching UI Sample 2!
            UserNotification::create([
                'user_id' => $alexa->id,
                'group_id' => $fishGroup->id,
                'type' => 'task_assigned',
                'title' => 'New Task Assignment',
                'body' => 'You were tasked to do the questionnaires for the respondents',
                'action_url' => route('surveys.index', ['group' => $fishGroup->id], false),
            ]);

            UserNotification::create([
                'user_id' => $alexa->id,
                'group_id' => $fishGroup->id,
                'type' => 'inclusion_request',
                'title' => 'Inclusion Request',
                'body' => 'Someone sends an inclusion request in your group research. Click to view',
                'action_url' => route('network.index', ['group' => $fishGroup->id], false),
            ]);
        }

        // 2. Proposal-Phase Group (demonstrating Multi-Group Membership & Phase 1/2 Proposal Gate)
        $proposalGroup = ResearchGroup::updateOrCreate(
            ['invite_code' => 'CPT-MANG26'],
            [
                'name' => 'Zamboanga Mangrove AI Lab',
                'title' => null,
                'subject' => 'Capstone Project I',
                'department' => 'College of Computing Studies',
                'theme' => 'Drone Imagery & Mangrove Canopy Health Indexing',
                'phase' => 'proposal',
                'proposal_date' => now()->addDays(5),
                'citation_style' => 'IEEE',
                'is_open_for_inclusion' => true,
                'created_by' => $marco->id,
            ]
        );

        GroupMembership::updateOrCreate(
            ['group_id' => $proposalGroup->id, 'user_id' => $marco->id],
            ['role' => 'leader', 'joined_at' => now()->subDays(5)]
        );
        GroupMembership::updateOrCreate(
            ['group_id' => $proposalGroup->id, 'user_id' => $alexa->id],
            ['role' => 'member', 'joined_at' => now()->subDays(4)]
        );
        $structure->initializeDefaultChannels($proposalGroup);

        if ($proposalGroup->titleProposals()->doesntExist()) {
            TitleProposal::create([
                'group_id' => $proposalGroup->id,
                'created_by' => $marco->id,
                'title' => 'Lightweight Vision Transformer for Mangrove Crown Dieback Detection in Zamboanga Coastal Wetlands',
                'abstract' => 'Proposes an edge-deployable aerial imagery pipeline to classify mangrove canopy stress levels across rehabilitating coastal zones.',
                'presentation_outline' => [
                    '1. Coastal Mangrove Monitoring Challenges',
                    '2. Related Aerial Computer Vision Studies',
                    '3. Dataset Acquisition & Model Pipeline',
                    '4. Field Validation Metrics (mIoU & F1)',
                ],
                'gist' => 'Reduces manual mangrove health survey time by 70% using calibrated drone orthomosaics.',
                'status' => 'draft',
                'is_ai_generated' => true,
            ]);
        }

        // 3. Published & System-Admin-Verified Group for Public Research Feed (Explore)
        $publishedGroup = ResearchGroup::updateOrCreate(
            ['invite_code' => 'CPT-MARC25'],
            [
                'name' => 'Mindanao Mariculture Analytics Group',
                'title' => 'Spatiotemporal Water Quality Modeling for Sustainable Seaweed and Finfish Mariculture Zones in Mindanao',
                'subject' => 'Graduate Thesis — Environmental Informatics',
                'department' => 'Graduate School of Marine & Environmental Sciences',
                'theme' => 'Precision Aquaculture & Marine Sustainability',
                'phase' => 'published',
                'paper_format' => 'imrad',
                'citation_style' => 'APA',
                'is_open_for_inclusion' => false,
                'created_by' => $jessa->id,
            ]
        );

        GroupMembership::updateOrCreate(
            ['group_id' => $publishedGroup->id, 'user_id' => $jessa->id],
            ['role' => 'leader', 'joined_at' => now()->subMonths(6)]
        );
        GroupMembership::updateOrCreate(
            ['group_id' => $publishedGroup->id, 'user_id' => $adviser->id],
            ['role' => 'adviser', 'joined_at' => now()->subMonths(6)]
        );

        PublicPublication::updateOrCreate(
            ['group_id' => $publishedGroup->id],
            [
                'published_title' => 'Spatiotemporal Water Quality Modeling for Sustainable Seaweed and Finfish Mariculture Zones in Mindanao',
                'abstract' => 'This study integrates multi-seasonal dissolved oxygen, salinity, turbidity, and sea-surface temperature telemetry across three coastal mariculture zones in Zamboanga Peninsula. Empirical cross-validation demonstrates 91.4% early-warning accuracy against localized algal stress events, providing an actionable decision-support protocol for municipal aquaculture cooperatives.',
                'keywords' => ['mariculture', 'water-quality', 'zamboanga', 'sustainable-fisheries'],
                'authors_snapshot_json' => [
                    ['id' => $jessa->id, 'name' => $jessa->name, 'major_field' => 'BS Statistics'],
                ],
                'adviser_confirmed_by' => $adviser->id,
                'adviser_confirmed_at' => now()->subDays(12),
                'adviser_remarks' => 'Exemplary empirical rigor and direct community utility for coastal aquaculture.',
                'defense_grade' => 'Passed with High Distinction',
                'is_verified' => true,
                'verified_by_admin' => $admin->id,
                'verified_at' => now()->subDays(10),
                'external_links_json' => [
                    'google_scholar' => 'https://scholar.google.com',
                    'researchgate' => 'https://www.researchgate.net',
                    'doi' => '10.5281/zenodo.captain2026',
                ],
                'views_count' => 142,
            ]
        );
    }
}
