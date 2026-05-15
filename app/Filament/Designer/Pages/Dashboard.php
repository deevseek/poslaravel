<?php
namespace App\Filament\Designer\Pages;
use App\Filament\Designer\Widgets\AdminDesignerStatsOverview;use App\Filament\Designer\Widgets\ContributorStatsOverview;use Filament\Pages\Dashboard as BaseDashboard;
class Dashboard extends BaseDashboard{public function getWidgets(): array{$u=auth('photobook_contributor')->user();return $u && $u->isAdminDesainer()?[AdminDesignerStatsOverview::class]:[ContributorStatsOverview::class];}}
