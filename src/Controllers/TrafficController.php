<?php
declare(strict_types=1);

namespace Havoc\Controllers;

use Havoc\Core\{DB, Response, Scope};

final class TrafficController extends Controller
{
    private function pick(): array
    {
        $doms = array_values(array_filter(Scope::domains($this->user()), fn($d) => $d['type'] !== 'alias'));
        $id = (int)$this->req->str('domain_id', '0');
        $d = null;
        foreach ($doms as $x) {
            if ($id ? (int)$x['id'] === $id : true) {
                $d = $x;
                break;
            }
        }
        if ($id && !$d) {
            $this->abort(404);                                   // not in scope
        }
        $days = (int)$this->req->str('days', '30');
        return [$doms, $d, in_array($days, [7, 30, 90, 365], true) ? $days : 30];
    }

    /** Referring-site filter: null = all, '' = direct, '*' = other sites, else a host name. In URLs direct is "-". */
    private function source(): ?string
    {
        $s = strtolower(trim($this->req->str('source', '')));
        if ($s === '') {
            return null;
        }
        if ($s === '-') {
            return '';
        }
        return $s === '*' || (strlen($s) <= 253 && preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $s)) ? $s : null;
    }

    /** Referring sites of the period, most traffic first: [rows (max $limit), other: {sites, hits, bytes}]. */
    private function sources(int $domainId, int $days, int $limit = 50): array
    {
        $from = gmdate('Y-m-d', time() - ($days - 1) * 86400);
        $rows = DB::all('SELECT host, SUM(hits) AS hits, SUM(bytes) AS bytes FROM traffic_sources WHERE domain_id = ? AND day >= ?
                         GROUP BY host ORDER BY SUM(bytes) DESC, SUM(hits) DESC', [$domainId, $from]);
        $top = [];
        $other = ['sites' => 0, 'hits' => 0, 'bytes' => 0];
        foreach ($rows as $r) {
            if ($r['host'] !== '*' && count($top) < $limit) {
                $top[] = $r;
                continue;
            }
            $other['sites'] += $r['host'] === '*' ? 0 : 1;
            $other['hits'] += (int)$r['hits'];
            $other['bytes'] += (int)$r['bytes'];
        }
        return [$top, $other];
    }

    /** One referring site per day, zero-filled, oldest first (no status classes for sources). */
    private function sourceSeries(int $domainId, int $days, string $host): array
    {
        $from = gmdate('Y-m-d', time() - ($days - 1) * 86400);
        $have = [];
        foreach (DB::all('SELECT day, hits, bytes FROM traffic_sources WHERE domain_id = ? AND day >= ? AND host = ?', [$domainId, $from, $host]) as $r) {
            $have[$r['day']] = $r;
        }
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = gmdate('Y-m-d', time() - $i * 86400);
            $out[] = ['day' => $day, 'bytes' => (int)($have[$day]['bytes'] ?? 0), 'hits' => (int)($have[$day]['hits'] ?? 0)];
        }
        return $out;
    }

    /** @return array<int,array> one row per day, zero-filled, oldest first */
    private function series(int $domainId, int $days): array
    {
        $from = gmdate('Y-m-d', time() - ($days - 1) * 86400);
        $have = [];
        foreach (DB::all('SELECT * FROM traffic_daily WHERE domain_id = ? AND day >= ?', [$domainId, $from]) as $r) {
            $have[$r['day']] = $r;
        }
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = gmdate('Y-m-d', time() - $i * 86400);
            $out[] = $have[$day] ?? ['day' => $day, 'bytes' => 0, 'hits' => 0, 's2' => 0, 's3' => 0, 's4' => 0, 's5' => 0];
        }
        return $out;
    }

    public function index(): Response
    {
        [$doms, $d, $days] = $this->pick();
        $source = $this->source();
        $series = !$d ? [] : ($source === null ? $this->series((int)$d['id'], $days) : $this->sourceSeries((int)$d['id'], $days, $source));
        [$sources, $other] = $d ? $this->sources((int)$d['id'], $days) : [[], []];
        return view('traffic/index', ['domains' => $doms, 'd' => $d, 'days' => $days, 'series' => $series, 'source' => $source,
            'sources' => $sources, 'other' => $other]);
    }

    public function export(): Response
    {
        [, $d, $days] = $this->pick();
        if (!$d) {
            $this->abort(404);
        }
        $name = 'traffic-' . (int)$d['id'] . '-' . $days . 'd';
        $source = $this->source();
        if ($this->req->str('what', '') === 'sources') {
            [$rows, $other] = $this->sources((int)$d['id'], $days, 100000);
            $out = "site,hits,bytes\n";
            foreach ($rows as $r) {
                $out .= implode(',', [$r['host'] === '' ? '(direct)' : $r['host'], (int)$r['hits'], (int)$r['bytes']]) . "\n";
            }
            if ($other['hits'] > 0) {
                $out .= '(other),' . $other['hits'] . ',' . $other['bytes'] . "\n";
            }
            $name .= '-sources';
        } elseif ($source !== null) {
            $out = "day,bytes,hits\n";
            foreach ($this->sourceSeries((int)$d['id'], $days, $source) as $r) {
                $out .= implode(',', [$r['day'], $r['bytes'], $r['hits']]) . "\n";
            }
            $name .= '-' . ($source === '' ? 'direct' : ($source === '*' ? 'other' : $source));
        } else {
            $out = "day,bytes,hits,status_2xx,status_3xx,status_4xx,status_5xx\n";
            foreach ($this->series((int)$d['id'], $days) as $r) {
                $out .= implode(',', [$r['day'], $r['bytes'], $r['hits'], $r['s2'], $r['s3'], $r['s4'], $r['s5']]) . "\n";
            }
        }
        return new Response($out, 200, ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="' . $name . '.csv"']);
    }
}
