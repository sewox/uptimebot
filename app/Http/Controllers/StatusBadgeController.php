<?php

namespace App\Http\Controllers;

use App\Models\StatusPage;
use App\Support\ComponentStatus;
use Illuminate\Http\Response;

class StatusBadgeController extends Controller
{
    public function __invoke(string $slug): Response
    {
        $statusPage = $this->visiblePage($slug);
        $overall = ComponentStatus::overall($statusPage->monitors()->get());

        [$label, $color] = match ($overall) {
            'down' => [__('Kesinti'), '#cf222e'],
            'degraded' => [__('Kısmi kesinti'), '#bf8700'],
            'maintenance' => [__('Bakım'), '#57606a'],
            'empty' => [__('Beklemede'), '#57606a'],
            default => [__('Operasyonel'), '#1a7f37'],
        };

        return $this->svg($statusPage->name, $label, $color);
    }

    public function monitor(string $slug, int $monitor): Response
    {
        $statusPage = $this->visiblePage($slug);

        $monitorModel = $statusPage->monitors()->where('monitors.id', $monitor)->firstOrFail();

        [$label, $color] = match (ComponentStatus::for($monitorModel)) {
            ComponentStatus::Down => [__('Kesinti'), '#cf222e'],
            ComponentStatus::Degraded => [__('Bozulmuş'), '#bf8700'],
            ComponentStatus::Maintenance => [__('Bakımda'), '#57606a'],
            ComponentStatus::Paused => [__('Duraklatıldı'), '#57606a'],
            ComponentStatus::Pending => [__('Bekliyor'), '#bf8700'],
            default => [__('Operasyonel'), '#1a7f37'],
        };

        return $this->svg($monitorModel->name, $label, $color);
    }

    private function visiblePage(string $slug): StatusPage
    {
        $statusPage = StatusPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        if (! $statusPage->isPublic()) {
            abort_unless(auth()->check(), 404);

            if ($statusPage->isPasswordProtected()) {
                abort_unless(session()->get('status_page_access_'.$statusPage->id) === true, 404);
            }
        }

        return $statusPage;
    }

    private function svg(string $label, string $value, string $color): Response
    {
        $label = mb_strlen($label) > 24 ? mb_substr($label, 0, 24).'…' : $label;
        $leftWidth = (int) ceil(mb_strlen($label) * 6.8) + 16;
        $rightWidth = (int) ceil(mb_strlen($value) * 6.8) + 16;
        $totalWidth = $leftWidth + $rightWidth;
        $labelX = (int) round($leftWidth / 2);
        $valueX = $leftWidth + (int) round($rightWidth / 2);

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$totalWidth}" height="20" role="img" aria-label="{$this->escape($label)}: {$this->escape($value)}">
  <title>{$this->escape($label)}: {$this->escape($value)}</title>
  <rect width="{$leftWidth}" height="20" fill="#555"/>
  <rect x="{$leftWidth}" width="{$rightWidth}" height="20" fill="{$color}"/>
  <text x="{$labelX}" y="14" text-anchor="middle" font-family="Verdana,DejaVu Sans,sans-serif" font-size="11" fill="#fff">{$this->escape($label)}</text>
  <text x="{$valueX}" y="14" text-anchor="middle" font-family="Verdana,DejaVu Sans,sans-serif" font-size="11" fill="#fff">{$this->escape($value)}</text>
</svg>
SVG;

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
