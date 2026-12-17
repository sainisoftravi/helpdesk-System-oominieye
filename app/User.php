<?php

namespace App;

use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Model;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

class User extends Model implements AuthenticatableContract, CanResetPasswordContract, OAuthenticatable
{
    use Authenticatable;
    use CanResetPassword;
    use HasApiTokens;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'users';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['user_name', 'email', 'password', 'active', 'first_name', 'last_name', 'ban', 'ext', 'mobile', 'profile_pic',
        'phone_number', 'company', 'agent_sign', 'account_type', 'account_status',
        'assign_group', 'primary_dpt', 'agent_tzone', 'work_shift_id', 'daylight_save', 'limit_access',
        'directory_listing', 'vacation_mode', 'vacation_start_date', 'vacation_end_date', 'backup_agent_id', 'role', 'is_super_admin', 'project_role', 'internal_note', 'country_code', 'country', 'not_accept_ticket', 'is_delete', 'gender', ];

    public function isSuperAdmin(): bool
    {
        return $this->role === 'admin' && (bool) $this->is_super_admin;
    }

    public function isDirector(): bool
    {
        return $this->role === 'director';
    }

    /**
     * Department IDs visible to a director.
     * Empty array means all departments are visible.
     *
     * @return array<int>
     */
    public function directorDepartmentIds(): array
    {
        if (!$this->isDirector() || empty($this->director_dept_ids)) {
            return [];
        }
        $decoded = is_array($this->director_dept_ids)
            ? $this->director_dept_ids
            : json_decode((string) $this->director_dept_ids, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $decoded), fn ($id) => $id > 0)));
    }

    public function isOnVacation(): bool
    {
        if (!empty($this->vacation_mode)) {
            return true;
        }
        $now = \Carbon\Carbon::now('Asia/Kolkata');
        $start = !empty($this->vacation_start_date) ? \Carbon\Carbon::parse((string) $this->vacation_start_date, 'Asia/Kolkata') : null;
        $end = !empty($this->vacation_end_date) ? \Carbon\Carbon::parse((string) $this->vacation_end_date, 'Asia/Kolkata') : null;
        if ($end && strlen((string) $this->vacation_end_date) <= 10) {
            $end = $end->endOfDay();
        }
        if ($start && $end) {
            return $now->betweenIncluded($start, $end);
        }
        if ($start && !$end) {
            return $now->gte($start);
        }
        if (!$start && $end) {
            return $now->lte($end);
        }

        return false;
    }

    public function canViewTeamActivity(): bool
    {
        return $this->isSuperAdmin() || !empty($this->can_view_team_activity);
    }

    public function isOnline(): bool
    {
        if ($this->isOnVacation() || empty($this->last_seen_at)) {
            return false;
        }

        return \Carbon\Carbon::parse($this->last_seen_at)->gte(\Carbon\Carbon::now()->subMinutes(5));
    }

    public function presenceStatus(): string
    {
        if ($this->isOnVacation()) {
            return 'On Vacation';
        }

        return $this->isOnline() ? 'Online' : 'Offline';
    }

    public function isTeamOrDeptLead(): bool
    {
        return \App\Model\helpdesk\Agent\Department::where('manager', '=', $this->id)->exists()
            || \App\Model\helpdesk\Agent\Teams::where('team_lead', '=', $this->id)->exists();
    }

    public function isProjectAdmin(): bool
    {
        return $this->project_role === 'project_admin';
    }

    public function workShift()
    {
        return $this->belongsTo(\App\Model\helpdesk\Project\WorkShift::class, 'work_shift_id');
    }

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array
     */
    protected $hidden = ['password', 'remember_token'];

    public function getProfilePicAttribute($value)
    {
        $info = $this->avatar();
        $pic = null;
        if ($info) {
            $pic = $this->checkArray('avatar', $info);
        }
        if (!$pic && $value) {
            $pic = '';
            $file = public_path('uploads/profilepic/'.$value);
            if ($file && file_exists($file)) {
                $type = pathinfo($file, PATHINFO_EXTENSION);
                $data = file_get_contents($file);
                $pic = 'data:image/'.$type.';base64,'.base64_encode($data);
            }
        }
        if (!$value) {
            $pic = \Gravatar::src($this->attributes['email']);
        }

        return $pic;
    }

    public function avatar()
    {
        $related = \App\UserAdditionalInfo::class;
        $foreignKey = 'owner';

        return $this->hasMany($related, $foreignKey)->select('value')->where('key', 'avatar')->first();
    }

    public function getOrganizationRelation()
    {
        $related = \App\Model\helpdesk\Agent_panel\User_org::class;
        $user_relation = $this->hasMany($related, 'user_id');
        $relation = $user_relation->first();
        if ($relation) {
            $org_id = $relation->org_id;
            $orgs = new \App\Model\helpdesk\Agent_panel\Organization();
            $org = $orgs->where('id', $org_id);

            return $org;
        }
    }

    public function getOrganization()
    {
        $name = '';
        if ($this->getOrganizationRelation()) {
            $org = $this->getOrganizationRelation()->first();
            if ($org) {
                $name = $org->name;
            }
        }

        return $name;
    }

    public function getOrgWithLink()
    {
        $name = '';
        $org = $this->getOrganization();
        if ($org !== '') {
            $orgs = $this->getOrganizationRelation()->first();
            if ($orgs) {
                $id = $orgs->id;
                $name = '<a href='.url('organizations/'.$id).'>'.ucfirst($org).'</a>';
            }
        }

        return $name;
    }

    public function getEmailAttribute($value)
    {
        if (!$value) {
            $value = \Lang::get('lang.not-available');
        }

        return $value;
    }

    public function getExtraInfo($id = '')
    {
        if ($id === '') {
            $id = $this->attributes['id'];
        }
        $info = new UserAdditionalInfo();
        $infos = $info->where('owner', $id)->pluck('value', 'key')->toArray();

        return $infos;
    }

    public function checkArray($key, $array)
    {
        $value = '';
        if (is_array($array)) {
            if (array_key_exists($key, $array)) {
                $value = $array[$key];
            }
        }

        return $value;
    }

    public function twitterLink()
    {
        $html = '';
        $info = $this->getExtraInfo();
        $username = $this->checkArray('username', $info);
        if ($username !== '') {
            $html = "<a href='https://twitter.com/".$username."' target='_blank'><i class='fa fa-twitter'> </i> Twitter</a>";
        }

        return $html;
    }

    public function name()
    {
        $first_name = $this->first_name;
        $last_name = $this->last_name;
        $name = $this->user_name;
        if ($first_name !== '' && $first_name !== null) {
            if ($last_name !== '' && $last_name !== null) {
                $name = $first_name.' '.$last_name;
            } else {
                $name = $first_name;
            }
        }

        return $name;
    }

    public function getFullNameAttribute()
    {
        return $this->name();
    }

    public function getFirstNameAttribute($value)
    {
        return strip_tags($value);
    }

    public function getLastNameAttribute($value)
    {
        return strip_tags($value);
    }

    public function getUserNameAttribute($value)
    {
        return strip_tags($value);
    }

    public function setFirstNameAttribute($value)
    {
        $this->attributes['first_name'] = strip_tags($value);
    }

    public function setLastNameAttribute($value)
    {
        $this->attributes['last_name'] = strip_tags($value);
    }

    public function setUserNameAttribute($value)
    {
        $this->attributes['user_name'] = strip_tags($value);
    }

    /**
     * Whether this account is on the ban list. Only end users are banned: an agent or admin email
     * on the list must not lock staff out of the helpdesk.
     *
     * @return bool
     */
    public function isBanned()
    {
        return (int) $this->ban === 1 && !in_array($this->role, ['agent', 'admin'], true);
    }

    /**
     * Whether an email address is on the ban list (see isBanned()).
     *
     * @param string|null $email
     *
     * @return bool
     */
    public static function isBannedEmail($email)
    {
        if (!is_string($email) || trim($email) === '') {
            return false;
        }

        return static::where('email', '=', trim($email))->where('ban', '=', 1)
            ->whereNotIn('role', ['agent', 'admin'])->exists();
    }

    /**
     * Whether this user/agent/admin currently has an active login lockout.
     */
    public function isLoginLocked(): bool
    {
        $security = \App\Model\helpdesk\Settings\Security::whereId('1')->first();
        if (!$security) {
            return false;
        }
        $threshold = (int) $security->backlist_threshold;
        $lockoutPeriod = max((int) $security->lockout_period, 0);
        if ($threshold < 1 || $lockoutPeriod < 1) {
            return false;
        }
        $identifiers = array_values(array_filter([$this->email, $this->user_name]));
        if (empty($identifiers)) {
            return false;
        }

        return \App\Model\helpdesk\Utility\AttemptLock::where('context', '=', 'account_login')
            ->whereIn('identifier', $identifiers)
            ->where('count', '>', $threshold)
            ->where('expires_at', '>', now())
            ->exists();
    }

    /**
     * Clear any active failed-login lockouts for this account.
     */
    public function unlockLoginAttempts(): void
    {
        $identifiers = array_values(array_filter([$this->email, $this->user_name]));
        if (!empty($identifiers)) {
            \App\Model\helpdesk\Utility\AttemptLock::where('context', '=', 'account_login')
                ->whereIn('identifier', $identifiers)
                ->delete();
        }
    }
}
