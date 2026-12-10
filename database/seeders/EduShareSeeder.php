<?php

namespace Database\Seeders;

use App\Models\AcademicResource;
use App\Models\AccessRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Department;
use App\Models\ResourcePermission;
use App\Models\ResourceReport;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class EduShareSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Departments
        $deptData = [
            ['code' => 'CSE', 'name' => 'Computer Science and Engineering'],
            ['code' => 'EEE', 'name' => 'Electrical and Electronic Engineering'],
            ['code' => 'ME', 'name' => 'Mechanical Engineering'],
            ['code' => 'CE', 'name' => 'Civil Engineering'],
            ['code' => 'BBA', 'name' => 'Business Administration'],
        ];

        $depts = [];
        foreach ($deptData as $d) {
            $depts[$d['code']] = Department::firstOrCreate(['code' => $d['code']], ['name' => $d['name']]);
        }

        // Update Admin user's department
        $admin = User::where('email', 'admin@admin.com')->first();
        if ($admin) {
            $admin->update([
                'department_id' => $depts['CSE']->id,
                'designation' => 'Chief Systems Administrator',
                'is_verified' => true,
            ]);
        }

        // 2. Courses
        $courseData = [
            ['dept' => 'CSE', 'code' => 'CSE 311', 'name' => 'Database Management Systems', 'semester' => '5th Semester', 'credits' => 3.0],
            ['dept' => 'CSE', 'code' => 'CSE 420', 'name' => 'Compiler Design', 'semester' => '7th Semester', 'credits' => 3.0],
            ['dept' => 'CSE', 'code' => 'CSE 215', 'name' => 'Data Structures and Algorithms', 'semester' => '3rd Semester', 'credits' => 4.0],
            ['dept' => 'CSE', 'code' => 'CSE 325', 'name' => 'Operating Systems & Concurrency', 'semester' => '5th Semester', 'credits' => 3.0],
            ['dept' => 'CSE', 'code' => 'CSE 470', 'name' => 'Software Engineering & System Architecture', 'semester' => '6th Semester', 'credits' => 3.0],
            ['dept' => 'CSE', 'code' => 'CSE 480', 'name' => 'Machine Learning & Deep Learning', 'semester' => '8th Semester', 'credits' => 3.0],
            ['dept' => 'EEE', 'code' => 'EEE 163', 'name' => 'Digital Logic and Circuit Design', 'semester' => '2nd Semester', 'credits' => 3.0],
            ['dept' => 'EEE', 'code' => 'EEE 241', 'name' => 'Signals and Systems', 'semester' => '4th Semester', 'credits' => 3.0],
        ];

        $courses = [];
        foreach ($courseData as $c) {
            $courses[$c['code']] = Course::firstOrCreate(
                ['code' => $c['code'], 'department_id' => $depts[$c['dept']]->id],
                ['name' => $c['name'], 'semester' => $c['semester'], 'credits' => $c['credits']]
            );
        }

        // 3. Faculty & Student Users
        $fac1 = User::updateOrCreate(
            ['email' => 'tariqul.islam@university.edu'],
            [
                'name' => 'Dr. Tariqul Islam',
                'user_type' => 'faculty',
                'department_id' => $depts['CSE']->id,
                'designation' => 'Associate Professor',
                'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=250&q=80',
                'bio' => 'Specializing in Distributed Database Systems, Query Optimization, and High-Performance Storage Architecture.',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
                'is_admin' => false,
                'is_verified' => true,
                'status' => 'active',
            ]
        );
        $fac1->syncRoles(['faculty']);

        $fac2 = User::updateOrCreate(
            ['email' => 'nusrat.jahan@university.edu'],
            [
                'name' => 'Prof. Nusrat Jahan',
                'user_type' => 'faculty',
                'department_id' => $depts['CSE']->id,
                'designation' => 'Professor',
                'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=250&q=80',
                'bio' => 'AI & Machine Learning Researcher. PhD from Tokyo Tech.',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
                'is_admin' => false,
                'is_verified' => true,
                'status' => 'active',
            ]
        );
        $fac2->syncRoles(['faculty']);

        $fac3 = User::updateOrCreate(
            ['email' => 'tanvir.ahmed@university.edu'],
            [
                'name' => 'Engr. Tanvir Ahmed',
                'user_type' => 'faculty',
                'department_id' => $depts['EEE']->id,
                'designation' => 'Assistant Professor',
                'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=250&q=80',
                'bio' => 'Embedded Systems, IoT architecture, and Digital Signal Processing researcher.',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
                'is_admin' => false,
                'is_verified' => false, // Pending admin approval demonstration
                'status' => 'active',
            ]
        );
        $fac3->syncRoles(['faculty']);

        $stu1 = User::updateOrCreate(
            ['email' => 'farhan.2021.cse@university.edu'],
            [
                'name' => 'Farhan Ahmed',
                'user_type' => 'student',
                'department_id' => $depts['CSE']->id,
                'student_id' => '2021-1-60-045',
                'semester' => '6th Semester',
                'avatar' => 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?auto=format&fit=crop&w=250&q=80',
                'bio' => 'Junior CSE Undergrad passionate about Database internals and Web scale architectures.',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
                'is_admin' => false,
                'is_verified' => true,
                'status' => 'active',
            ]
        );
        $stu1->syncRoles(['student']);

        $stu2 = User::updateOrCreate(
            ['email' => 'anika.2022.cse@university.edu'],
            [
                'name' => 'Anika Tabassum',
                'user_type' => 'student',
                'department_id' => $depts['CSE']->id,
                'student_id' => '2022-2-60-112',
                'semester' => '4th Semester',
                'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=250&q=80',
                'bio' => 'Sophomore preparing for competitive programming and systems design.',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
                'is_admin' => false,
                'is_verified' => true,
                'status' => 'active',
            ]
        );
        $stu2->syncRoles(['student']);

        // 4. Academic Resources
        $res1 = AcademicResource::firstOrCreate(
            ['file_name' => 'CSE311_BPlusTree_Optimization_v2.pdf'],
            [
                'title' => 'B+ Tree Indexing & SQL Query Cost Optimization Master Notes',
                'description' => 'Detailed handwritten and verified lecture notes covering B-Tree vs B+ Tree node splitting, disk block IO calculation, index selectivity, and Postgres EXPLAIN ANALYZE execution plan breakdown.',
                'faculty_id' => $fac1->id,
                'department_id' => $depts['CSE']->id,
                'course_id' => $courses['CSE 311']->id,
                'course_code' => 'CSE 311',
                'course_name' => 'Database Management Systems',
                'semester' => '5th Semester',
                'topic' => 'Storage Engines & Query Optimization',
                'resource_type' => 'pdf',
                'visibility' => 'restricted',
                'file_url' => '/assets/docs/b_tree_query_optimization.pdf',
                'file_size' => '4.8 MB',
                'tags' => ['B+ Tree', 'Indexing', 'Query Plan', 'Database Internals'],
                'views_count' => 142,
                'downloads_count' => 38,
                'preview_content' => "CHAPTER 4: ADVANCED DATABASE INDEXING ARCHITECTURE\nB+ Tree Structural Invariants: Balanced Search Tree, Order M, Data pointers in Leaf Nodes, Doubly-Linked Leaf Nodes.",
            ]
        );

        AcademicResource::firstOrCreate(
            ['file_name' => 'CSE420_Lecture08_LL1_Parsing.pptx'],
            [
                'title' => 'LL(1) Top-Down Parser Construction & First-Follow Set Cheat Sheet',
                'description' => 'Presentation slides and practice problem sheets for constructing parsing tables, eliminating left recursion, and computing First/Follow sets.',
                'faculty_id' => $fac1->id,
                'department_id' => $depts['CSE']->id,
                'course_id' => $courses['CSE 420']->id,
                'course_code' => 'CSE 420',
                'course_name' => 'Compiler Design',
                'semester' => '7th Semester',
                'topic' => 'Syntax Analysis & Parsing Tables',
                'resource_type' => 'slides',
                'visibility' => 'restricted',
                'file_url' => '/assets/slides/compiler_parsing_ll1.pptx',
                'file_size' => '7.2 MB',
                'slide_count' => 36,
                'tags' => ['Compiler', 'LL(1)', 'Syntax Analysis'],
                'views_count' => 89,
                'downloads_count' => 19,
                'preview_content' => "SLIDE 1: Context-Free Grammars & Parsing Ambiguity\nSLIDE 2: Left Recursion Elimination\nSLIDE 3: FIRST & FOLLOW Sets",
            ]
        );

        AcademicResource::firstOrCreate(
            ['file_name' => 'CSE215_Lecture_Graph_Shortest_Paths.mp4'],
            [
                'title' => 'Graph Theory Algorithms: Dijkstra, Bellman-Ford & Floyd-Warshall',
                'description' => 'Full 52-minute university classroom recorded lecture with whiteboarding walkthrough of greedy shortest-path proofs.',
                'faculty_id' => $fac2->id,
                'department_id' => $depts['CSE']->id,
                'course_id' => $courses['CSE 215']->id,
                'course_code' => 'CSE 215',
                'course_name' => 'Data Structures and Algorithms',
                'semester' => '3rd Semester',
                'topic' => 'Graph Algorithms & Shortest Paths',
                'resource_type' => 'video',
                'visibility' => 'public',
                'file_url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4',
                'file_size' => '340 MB',
                'duration' => '52:14',
                'tags' => ['Dijkstra', 'Graph Theory', 'Algorithms'],
                'views_count' => 310,
                'downloads_count' => 95,
                'preview_content' => "00:00 Introduction & Graph Representations\n08:30 Dijkstra's Greedy Choice Property Proof\n42:10 Bellman-Ford Algorithm",
            ]
        );

        AcademicResource::firstOrCreate(
            ['file_name' => 'CSE325_Concurrency_Semaphores_Guide.pdf'],
            [
                'title' => 'Operating Systems: Process Synchronization, Semaphores & Dining Philosophers',
                'description' => 'Comprehensive study manual analyzing race conditions, critical section problem criteria, Peterson algorithm, and POSIX mutex implementations.',
                'faculty_id' => $fac1->id,
                'department_id' => $depts['CSE']->id,
                'course_id' => $courses['CSE 325']->id,
                'course_code' => 'CSE 325',
                'course_name' => 'Operating Systems & Concurrency',
                'semester' => '5th Semester',
                'topic' => 'Concurrency & Deadlock Prevention',
                'resource_type' => 'pdf',
                'visibility' => 'public',
                'file_url' => '/assets/docs/os_process_synchronization.pdf',
                'file_size' => '3.1 MB',
                'tags' => ['Operating Systems', 'Semaphores', 'Deadlock'],
                'views_count' => 220,
                'downloads_count' => 78,
                'preview_content' => "SECTION 1: THE CRITICAL SECTION PROBLEM\n1. Mutual Exclusion\n2. Progress\n3. Bounded Waiting",
            ]
        );

        AcademicResource::firstOrCreate(
            ['file_name' => 'CSE470_Capstone_SRS_Standard_2026.docx'],
            [
                'title' => 'Software Requirements Specification (SRS) & Architecture Blueprint Template',
                'description' => 'Official IEEE 830-1998 aligned SRS template, UML Class Diagrams, Sequence Diagrams, and RESTful API contract specifications.',
                'faculty_id' => $fac2->id,
                'department_id' => $depts['CSE']->id,
                'course_id' => $courses['CSE 470']->id,
                'course_code' => 'CSE 470',
                'course_name' => 'Software Engineering & System Architecture',
                'semester' => '6th Semester',
                'topic' => 'System Design & Final Defense Prep',
                'resource_type' => 'notes',
                'visibility' => 'restricted',
                'file_url' => '/assets/docs/cse470_srs_template.docx',
                'file_size' => '2.4 MB',
                'tags' => ['SRS', 'Capstone', 'UML'],
                'views_count' => 165,
                'downloads_count' => 42,
                'preview_content' => "CAPSTONE SRS TEMPLATE (IEEE-830 COMPLIANT)\n1. Overall Description\n2. System Features & Functional Requirements",
            ]
        );

        AcademicResource::firstOrCreate(
            ['file_name' => 'avl_tree_complete.cpp'],
            [
                'title' => 'Self-Balancing AVL Trees & Red-Black Trees C++ Implementation Codebase',
                'description' => 'Production-ready, memory-leak free C++ template implementation of AVL Tree rotations and balance factor calculation.',
                'faculty_id' => $fac1->id,
                'department_id' => $depts['CSE']->id,
                'course_id' => $courses['CSE 215']->id,
                'course_code' => 'CSE 215',
                'course_name' => 'Data Structures and Algorithms',
                'semester' => '3rd Semester',
                'topic' => 'Balanced Search Trees',
                'resource_type' => 'code',
                'visibility' => 'public',
                'file_url' => '/assets/code/avl_tree_implementation.cpp',
                'file_size' => '32 KB',
                'tags' => ['C++', 'AVL Tree', 'Algorithms Lab'],
                'views_count' => 195,
                'downloads_count' => 88,
                'preview_content' => "struct Node { int key; Node* left; Node* right; int height; };",
            ]
        );

        $res7 = AcademicResource::firstOrCreate(
            ['file_name' => 'EEE163_KMap_Solved_Problems.pdf'],
            [
                'title' => "Karnaugh Maps Minimization & Don't Care States Solved Question Bank",
                'description' => 'Step-by-step solved 4-variable and 5-variable K-maps with grouping rules and NAND-only implementation diagrams.',
                'faculty_id' => $fac3->id,
                'department_id' => $depts['EEE']->id,
                'course_id' => $courses['EEE 163']->id,
                'course_code' => 'EEE 163',
                'course_name' => 'Digital Logic and Circuit Design',
                'semester' => '2nd Semester',
                'topic' => 'Boolean Algebra & Logic Simplification',
                'resource_type' => 'pdf',
                'visibility' => 'public',
                'file_url' => '/assets/docs/karnaugh_maps_solved.pdf',
                'file_size' => '5.6 MB',
                'tags' => ['Digital Logic', 'K-Map', 'EEE'],
                'views_count' => 280,
                'downloads_count' => 110,
                'preview_content' => "K-MAP 4-VARIABLE MINIMIZATION RULES\n1. Gray Code Ordering\n2. Group sizes must be powers of two",
            ]
        );

        AcademicResource::firstOrCreate(
            ['file_name' => 'CSE480_Lecture_ResNet_Architecture.mp4'],
            [
                'title' => 'Convolutional Neural Networks: ResNet Skip Connections & Transfer Learning',
                'description' => 'Video lecture explaining vanishing gradient problem, identity mapping in residual blocks, and fine-tuning ImageNet weights.',
                'faculty_id' => $fac2->id,
                'department_id' => $depts['CSE']->id,
                'course_id' => $courses['CSE 480']->id,
                'course_code' => 'CSE 480',
                'course_name' => 'Machine Learning & Deep Learning',
                'semester' => '8th Semester',
                'topic' => 'Deep Learning & Computer Vision',
                'resource_type' => 'video',
                'visibility' => 'restricted',
                'file_url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/TearsOfSteel.mp4',
                'file_size' => '410 MB',
                'duration' => '44:18',
                'tags' => ['Deep Learning', 'ResNet', 'PyTorch'],
                'views_count' => 115,
                'downloads_count' => 24,
                'preview_content' => "DEEP LEARNING WORKSHOP SYLLABUS\nF(x) = H(x) - x => H(x) = F(x) + x",
            ]
        );

        // 5. Access Request & Permission
        AccessRequest::firstOrCreate(
            ['resource_id' => $res1->id, 'student_id' => $stu1->id],
            [
                'faculty_id' => $fac1->id,
                'status' => 'approved',
                'reason' => 'Enrolled in CSE 311 retake course. Need comprehensive notes to prepare for mid-term.',
                'feedback' => 'Approved for academic study.',
                'requested_at' => now()->subDays(5),
                'reviewed_at' => now()->subDays(4),
                'expires_at' => now()->addMonths(3)->toDateString(),
            ]
        );

        ResourcePermission::firstOrCreate(
            ['resource_id' => $res1->id, 'student_id' => $stu1->id],
            [
                'approved_by' => $fac1->id,
                'granted_at' => now()->subDays(4),
                'expires_at' => now()->addMonths(3)->toDateString(),
            ]
        );

        // 6. Resource Reports
        ResourceReport::firstOrCreate(
            ['resource_id' => $res7->id, 'reporter_id' => $stu1->id],
            [
                'resource_title' => $res7->title,
                'reporter_name' => $stu1->name,
                'reporter_role' => 'student',
                'reason' => 'incorrect_subject',
                'description' => 'Problem #4 has a small typographical error in the 5-variable grouping diagram table on page 3.',
                'status' => 'pending',
            ]
        );

        // 7. Initial Activity Logs
        if (ActivityLog::count() === 0) {
            ActivityLog::create([
                'user_id' => $fac1->id,
                'user_name' => $fac1->name,
                'user_role' => 'faculty',
                'action' => 'RESOURCE_UPLOAD',
                'details' => 'Uploaded restricted PDF "B+ Tree Indexing & SQL Query Cost Optimization Master Notes" for CSE 311',
                'ip_address' => '192.168.1.45',
            ]);
            ActivityLog::create([
                'user_id' => $fac1->id,
                'user_name' => $fac1->name,
                'user_role' => 'faculty',
                'action' => 'ACCESS_APPROVED',
                'details' => 'Granted access to Farhan Ahmed for resource CSE311_BPlusTree_Optimization_v2.pdf',
                'ip_address' => '192.168.1.45',
            ]);
            ActivityLog::create([
                'user_id' => $stu2->id,
                'user_name' => $stu2->name,
                'user_role' => 'student',
                'action' => 'REQUEST_SUBMITTED',
                'details' => 'Submitted access request for resource CSE470_Capstone_SRS_Standard_2026.docx',
                'ip_address' => '192.168.1.92',
            ]);
            ActivityLog::create([
                'user_id' => $admin?->id,
                'user_name' => $admin?->name ?? 'Admin',
                'user_role' => 'admin',
                'action' => 'CATALOG_UPDATE',
                'details' => 'Added course CSE 480 Machine Learning & Deep Learning to department CSE',
                'ip_address' => '10.0.0.1',
            ]);
        }
    }
}
