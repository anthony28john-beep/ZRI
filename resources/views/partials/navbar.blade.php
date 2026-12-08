@php
    $links = [];
    if ($portalRole === 'student') {
        foreach ([['dashboard', 'Home', 'home', 'Your game dashboard'], ['student.learning-hub', 'Learning Hub', 'learning', 'Safety lessons for your next mission'], ['student.about-game', 'About the Game', 'book', 'Explore the game and how to play'], ['student.scoreboard', 'Scoreboard', 'trophy', 'View your scores and leaderboard'], ['student.play-game', 'Download Game', 'download', 'Get the game for Windows or Android']] as [$destination, $label, $icon, $description]) {
            $links[] = ['url' => route($destination), 'label' => $label, 'icon' => $icon, 'description' => $description, 'primary' => $icon === 'download', 'active' => request()->routeIs($destination)];
        }
    } else {
        foreach ([['home', 'Overview', 'home', 'Your teaching dashboard'], ['students', 'Students', 'users', 'Class roster and student results'], ['progress', 'Progress', 'chart', 'Scores, attempts, and completion'], ['leaderboard', 'Leaderboard', 'trophy', 'Celebrate student achievement'], ['students.import', 'Import Students', 'upload', 'Upload your class student list'], ['applications', 'Block Applications', 'inbox', 'Review requests to join your blocks']] as [$section, $label, $icon, $description]) {
            $links[] = ['url' => route('teacher.'.$section, request()->only('class')), 'label' => $label, 'icon' => $icon, 'description' => $description, 'tool' => in_array($section, ['students.import', 'applications']),
                'active' => $section === 'students' ? request()->routeIs('teacher.students', 'teacher.students.show', 'teacher.students.remove') : request()->routeIs('teacher.'.$section, 'teacher.'.$section.'.*')];
        }
    }
@endphp
<x-workspace-navigation :role="$portalRole" :links="$links" />
