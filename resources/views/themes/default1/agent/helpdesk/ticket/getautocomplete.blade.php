<?php

$term = trim((string) request('term'));
if ($term === '') {
    echo json_encode([]);

    return;
}

$users = app\User::where('active', '=', 1)
    ->where(function ($q) use ($term) {
        $like = '%' . $term . '%';
        $q->where('email', 'LIKE', $like)
            ->orWhere('first_name', 'LIKE', $like)
            ->orWhere('last_name', 'LIKE', $like)
            ->orWhere('user_name', 'LIKE', $like)
            ->orWhere('mobile', 'LIKE', $like)
            ->orWhereRaw("CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) LIKE ?", [$like]);
    })
    ->orderBy('first_name')
    ->limit(20)
    ->get();

$json = [];
foreach ($users as $user) {
    $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: $user->user_name;
    $roleTag = $user->role && $user->role !== 'user' ? ' [' . ucfirst($user->role) . ']' : '';
    $resolvedCountry = $user->country;
    if (empty($resolvedCountry) && $user->role && $user->role !== 'user') {
        $resolvedCountry = \App\Model\helpdesk\Agent\Teams::join('team_assign_agent', 'teams.id', '=', 'team_assign_agent.team_id')
            ->where('team_assign_agent.agent_id', '=', $user->id)
            ->whereNotNull('teams.country')
            ->where('teams.country', '!=', '')
            ->value('teams.country');
    }
    if (empty($resolvedCountry) && !empty($user->country_code)) {
        $codeClean = ltrim(trim((string) $user->country_code), '+');
        if ($codeClean !== '') {
            $resolvedCountry = \App\Model\helpdesk\Utility\CountryCode::where('phonecode', '=', $codeClean)->value('name');
        }
    }
    $parts = ['Name: ' . $fullName . $roleTag, 'Email: <' . $user->email . '>'];
    if (!empty($user->mobile)) {
        $parts[] = 'Mobile: ' . $user->mobile;
    }
    if (!empty($resolvedCountry)) {
        $parts[] = 'Country: ' . $resolvedCountry;
    }

    $json[] = [
        'value'        => $user->email,
        'label'        => implode(' | ', $parts),
        'email'        => $user->email,
        'user_name'    => $user->user_name,
        'first_name'   => $user->first_name,
        'last_name'    => $user->last_name,
        'country_code' => $user->country_code,
        'mobile'       => $user->mobile,
        'phone_number' => $user->phone_number,
        'country'      => $resolvedCountry,
    ];
}

echo json_encode($json);
