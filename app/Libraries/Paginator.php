<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseBuilder;

/**
 * Paginasi sederhana berbasis Query Builder dengan markup Bootstrap 5.
 * Parameter halaman: ?page=N. Parameter lain pada query string dipertahankan.
 */
class Paginator
{
    public array $items = [];
    public int $page    = 1;
    public int $perPage = 10;
    public int $total   = 0;
    public int $pages   = 1;

    /**
     * @param BaseBuilder $builder filter/join/select sudah terpasang, TANPA orderBy
     * @param string      $orderBy contoh: 'j.created_at DESC'
     */
    public static function make(BaseBuilder $builder, string $orderBy = '', ?int $perPage = null): self
    {
        $p          = new self();
        $p->perPage = max(1, $perPage ?? (int) config('Jobportal')->perPage);
        $p->total   = (int) $builder->countAllResults(false);
        $p->pages   = max(1, (int) ceil($p->total / $p->perPage));
        $p->page    = min(max(1, (int) service('request')->getGet('page')), $p->pages);

        if ($orderBy !== '') {
            $builder->orderBy($orderBy, '', false);
        }
        $p->items = $builder->limit($p->perPage, ($p->page - 1) * $p->perPage)->get()->getResult();

        return $p;
    }

    public function from(): int
    {
        return $this->total === 0 ? 0 : (($this->page - 1) * $this->perPage) + 1;
    }

    public function to(): int
    {
        return min($this->total, $this->page * $this->perPage);
    }

    private function url(int $page): string
    {
        $query = service('request')->getGet() ?? [];
        unset($query['page']);
        if ($page > 1) {
            $query['page'] = $page;
        }
        $base = current_url();
        return $base . ($query ? '?' . http_build_query($query) : '');
    }

    public function links(): string
    {
        $info = '<div class="small text-muted">Menampilkan <strong>' . $this->from() . '–' . $this->to()
            . '</strong> dari <strong>' . number_format($this->total, 0, ',', '.') . '</strong> data</div>';

        if ($this->pages <= 1) {
            return '<div class="d-flex justify-content-between align-items-center mt-3">' . $info . '</div>';
        }

        $window = 2;
        $start  = max(1, $this->page - $window);
        $end    = min($this->pages, $this->page + $window);

        $li = static function (string $label, ?string $href, bool $active = false, bool $disabled = false): string {
            $cls = 'page-item' . ($active ? ' active' : '') . ($disabled ? ' disabled' : '');
            $a   = $href !== null && ! $disabled
                ? '<a class="page-link" href="' . esc($href, 'attr') . '">' . $label . '</a>'
                : '<span class="page-link">' . $label . '</span>';
            return '<li class="' . $cls . '">' . $a . '</li>';
        };

        $html = '<nav aria-label="Navigasi halaman"><ul class="pagination pagination-sm mb-0">';
        $html .= $li('<i class="bi bi-chevron-left"></i>', $this->url($this->page - 1), false, $this->page <= 1);
        if ($start > 1) {
            $html .= $li('1', $this->url(1));
            if ($start > 2) {
                $html .= $li('…', null, false, true);
            }
        }
        for ($i = $start; $i <= $end; $i++) {
            $html .= $li((string) $i, $this->url($i), $i === $this->page);
        }
        if ($end < $this->pages) {
            if ($end < $this->pages - 1) {
                $html .= $li('…', null, false, true);
            }
            $html .= $li((string) $this->pages, $this->url($this->pages));
        }
        $html .= $li('<i class="bi bi-chevron-right"></i>', $this->url($this->page + 1), false, $this->page >= $this->pages);
        $html .= '</ul></nav>';

        return '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">' . $info . $html . '</div>';
    }
}
