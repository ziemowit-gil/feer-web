<?php

namespace Database\Seeders;

use App\Models\NavItem;
use App\Models\SiteSetting;
use App\Modules\ModuleManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Modules\Ready4IT_ReadyTeam\Models\TeamGroup;
use Modules\Ready4IT_ReadyTeam\Models\TeamMember;

/**
 * Włącza moduł ReadyTeam, wczytuje zespół i dodaje go do menu pod „O nas”. Dane osób i zdjęcia nie są w repozytorium
 * (jest publiczne): seeder bierze je z storage/app/import-ready4it/team.json i katalogu team obok. Bez pliku nic nie dodaje.
 * Ponowne uruchomienie odświeża osoby o tych samych nazwiskach i nie rusza pozostałych.
 */
class Ready4itTeamSeeder extends Seeder
{
    public function run(): void
    {
        $modules = app(ModuleManager::class);
        $manifest = $modules->get('ready4it_readyteam');
        if (! $manifest) {
            return;
        }
        if (! $modules->isActive('ready4it_readyteam')) {
            $modules->install($manifest);
            Artisan::call('migrate', ['--path' => $manifest->path('database', 'migrations'), '--realpath' => true, '--force' => true]);
            $modules->activate('ready4it_readyteam');
            app()->register($manifest->provider);
        }

        $dir = storage_path('app/import-ready4it');
        $data = is_file($dir.'/team.json') ? json_decode((string) file_get_contents($dir.'/team.json'), true) : null;
        if (! $data) {
            return;
        }
        $site = SiteSetting::current();

        $ids = [];
        foreach ($data['people'] as $i => $person) {
            $member = TeamMember::updateOrCreate(['site_id' => $site->id, 'name' => $person['name']], [
                'role' => $person['role'], 'bio' => $person['bio'], 'linkedin_url' => $person['linkedin'], 'order' => $i + 1,
            ]);
            $photo = $dir.'/team/'.basename((string) $person['photo']);
            if (is_file($photo)) {
                $member->addMedia($photo)->preservingOriginal()->toMediaCollection('photo');
            }
            $ids[$person['name']] = $member->id;
        }
        foreach ($data['groups'] as $i => $row) {
            TeamGroup::updateOrCreate(['site_id' => $site->id, 'name' => $row['name']], ['order' => $i + 1])
                ->members()->syncWithoutDetaching(array_values(array_intersect_key($ids, array_flip($row['members']))));
        }

        $about = NavItem::query()->where('site_id', $site->id)->where('location', 'main')->whereNull('parent_id')->where('label', 'O nas')->first();
        if ($about && ! NavItem::query()->where('site_id', $site->id)->where('url', '/readyteam')->exists()) {
            $about->update(['type' => 'dropdown']);
            foreach (['O fundacji' => '/o-nas', 'ReadyTeam' => '/readyteam'] as $label => $url) {
                NavItem::create(['site_id' => $site->id, 'parent_id' => $about->id, 'label' => $label, 'url' => $url, 'type' => 'link', 'location' => 'main', 'is_active' => true, 'order' => $url === '/o-nas' ? 1 : 2]);
            }
        }
    }
}
