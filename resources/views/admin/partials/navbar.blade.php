@php
    $links = [];
    foreach ([['dashboard', 'Overview', 'home', 'Your administration dashboard'], ['admin.users.index', 'Accounts', 'users', 'Manage student and teacher accounts'], ['admin.classes', 'Classes', 'classes', 'Blocks and teacher assignments'], ['admin.students.activations', 'Activations', 'inbox', 'Review pending student activations'], ['admin.users.create', 'Create Account', 'add-user', 'Add a student or teacher account']] as [$destination, $label, $icon, $description]) {
        $active = request()->routeIs($destination)
            || ($destination === 'admin.users.index' && request()->routeIs('admin.users.delete'))
            || ($destination === 'admin.students.activations' && request()->routeIs('admin.students.invitation.*'))
            || ($destination === 'admin.classes' && request()->routeIs('admin.blocks.*'));
        $links[] = ['url' => route($destination), 'label' => $label, 'icon' => $icon, 'description' => $description, 'primary' => $destination === 'admin.users.create', 'active' => $active];
    }
@endphp
<x-workspace-navigation role="admin" :links="$links" />
