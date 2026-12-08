<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class UserSeeder extends AbstractSeeder
{
    public function run(): void
    {
        $insertingData = [];

        foreach ($this->getData() as $row) {
            if (empty($row[0]) || empty($row[1]) || empty($row[2])) {
                continue;
            }

            $insertingData[] = [
                User::PARAM_ID => $row[0],
                User::PARAM_NAME => $row[1],
                User::PARAM_EMAIL => $row[1] . '@localhost.ru',
                User::PARAM_PASSWORD => Hash::make(Str::password(8)),
                User::PARAM_TOKEN_HASH => hash('sha256', $row[2]),
                Model::CREATED_AT => Carbon::now(),
                Model::UPDATED_AT => Carbon::now(),
            ];
        }

        if (empty($insertingData)) {
            throw new RuntimeException('Not found data for seeding');
        }

        DB::table(User::TABLE_NAME)->insert($insertingData);

        DB::table(Role::TABLE_NAME)->insertOrIgnore([
            [
                'code' => RoleCode::ADMIN,
                'title' => 'Admin',
                'date_created' => now(),
            ],
            [
                'code' => RoleCode::USER,
                'title' => 'User',
                'date_created' => now(),
            ],
            [
                'code' => RoleCode::API,
                'title' => 'API',
                'date_created' => now(),
            ],
            [
                'code' => RoleCode::BOT,
                'title' => 'Bot',
                'date_created' => now(),
            ],
            [
                'code' => RoleCode::MODERATOR,
                'title' => 'Moderator',
                'date_created' => now(),
            ],
            [
                'code' => RoleCode::MANAGER,
                'title' => 'Manager',
                'date_created' => now(),
            ],
            [
                'code' => RoleCode::CONTENT_MANAGER,
                'title' => 'Content Manager',
                'date_created' => now(),
            ],
            [
                'code' => RoleCode::CUSTOMER,
                'title' => 'Customer',
                'date_created' => now(),
            ],
        ]);

        $adminRoleId = DB::table(Role::TABLE_NAME)
            ->where(Role::PARAM_CODE, RoleCode::ADMIN)
            ->value(Role::PARAM_ID);

        $userRoleId = DB::table(Role::TABLE_NAME)
            ->where(Role::PARAM_CODE, RoleCode::USER)
            ->value(Role::PARAM_ID);

        DB::table(User::TABLE_NAME)
            ->select(User::PARAM_ID, User::PARAM_NAME)
            ->orderBy(User::PARAM_ID)
            ->each(function ($user) use ($adminRoleId, $userRoleId) {
                $rolesData = [
                    [
                        'user_id' => $user->id,
                        'role_id' => $userRoleId,
                    ],
                ];

                if (in_array($user->name, [env('NAME_ADMIN'), env('NAME_USER_1')])) {
                    $rolesData[] = [
                        'user_id' => $user->id,
                        'role_id' => $adminRoleId,
                    ];
                }

                DB::table('role_user')->insertOrIgnore($rolesData);
            });
    }

    private function getData(): array
    {
        return [
            [
                env('ID_ADMIN'),
                env('NAME_ADMIN'),
                env('TOKEN_ADMIN'),
            ],
            [
                env('ID_USER_1'),
                env('NAME_USER_1'),
                env('TOKEN_USER_1'),
            ],
            [
                env('ID_USER_2'),
                env('NAME_USER_2'),
                env('TOKEN_USER_2'),
            ],
            [
                env('ID_USER_3'),
                env('NAME_USER_3'),
                env('TOKEN_USER_3'),
            ],
        ];
    }
}
