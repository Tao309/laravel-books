<?php

use App\Enums\RoleCode;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $username = env('NAME_PARSER');
        $token = env('TOKEN_PARSER');

        if (empty($username) || empty($token)) {
            return;
        }

        DB::table(User::TABLE_NAME)->insertOrIgnore([
            User::PARAM_NAME => $username,
            User::PARAM_TOKEN_HASH => hash('sha256', $token),
            User::PARAM_EMAIL => $username . '@localhost.ru',
            User::PARAM_PASSWORD => Hash::make(Str::password(8)),
            Model::CREATED_AT => Carbon::now(),
            Model::UPDATED_AT => Carbon::now(),
        ]);

        $userId = DB::table(User::TABLE_NAME)
            ->where(User::PARAM_NAME, $username)
            ->value(User::PARAM_ID);

        $adminRoleId = DB::table(Role::TABLE_NAME)
            ->where(Role::PARAM_CODE, RoleCode::ADMIN)
            ->value(Role::PARAM_ID);

        $userRoleId = DB::table(Role::TABLE_NAME)
            ->where(Role::PARAM_CODE, RoleCode::USER)
            ->value(Role::PARAM_ID);

        $rolesData = [
            [
                'user_id' => $userId,
                'role_id' => $userRoleId,
            ],
            [
                'user_id' => $userId,
                'role_id' => $adminRoleId,
            ],
        ];

        DB::table('role_user')->insertOrIgnore($rolesData);
    }

    public function down(): void
    {
        $username = env('NAME_PARSER');

        DB::table(User::TABLE_NAME)->where(User::PARAM_NAME, $username)->delete();
    }
};
