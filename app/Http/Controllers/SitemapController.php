<?php

namespace App\Http\Controllers;

use App\Domain\Entities\Job;
use App\Domain\Entities\Company;
use App\Enums\JobStatus;
use Illuminate\Http\Response;

/**
 * Generates sitemap.xml for search engine indexing (e.g. Google).
 */
class SitemapController extends Controller
{
    private const LOCALES = ['en', 'ar'];

    private const STATIC_PAGES = [
        ['path' => '', 'priority' => 1.0, 'changefreq' => 'daily'],
        ['path' => '/jobs', 'priority' => 0.9, 'changefreq' => 'hourly'],
        ['path' => '/companies', 'priority' => 0.8, 'changefreq' => 'daily'],
        ['path' => '/about', 'priority' => 0.5, 'changefreq' => 'monthly'],
        ['path' => '/contact', 'priority' => 0.5, 'changefreq' => 'monthly'],
        ['path' => '/privacy', 'priority' => 0.3, 'changefreq' => 'yearly'],
        ['path' => '/terms', 'priority' => 0.3, 'changefreq' => 'yearly'],
    ];

    public function __invoke(): Response
    {
        $baseUrl = rtrim(config('app.url'), '/');
        $today = now()->toDateString();
        $urls = [];

        // Static pages for each locale
        foreach (self::LOCALES as $locale) {
            foreach (self::STATIC_PAGES as $page) {
                $loc = $baseUrl . '/' . $locale . $page['path'];
                $urls[] = $this->urlEntry($loc, $today, $page['changefreq'], $page['priority']);
            }
        }

        // Active jobs (public listing pages)
        $jobs = Job::query()
            ->where('status', JobStatus::ACTIVE->value)
            ->select(['id', 'updated_at'])
            ->get();

        foreach ($jobs as $job) {
            $lastmod = $job->updated_at ? $job->updated_at->toDateString() : $today;
            foreach (self::LOCALES as $locale) {
                $loc = "{$baseUrl}/{$locale}/jobs/{$job->id}";
                $urls[] = $this->urlEntry($loc, $lastmod, 'weekly', 0.7);
            }
        }

        // Companies
        $companies = Company::query()
            ->select(['id', 'updated_at'])
            ->get();

        foreach ($companies as $company) {
            $lastmod = $company->updated_at ? $company->updated_at->toDateString() : $today;
            foreach (self::LOCALES as $locale) {
                $loc = "{$baseUrl}/{$locale}/companies/{$company->id}";
                $urls[] = $this->urlEntry($loc, $lastmod, 'monthly', 0.6);
            }
        }

        $xml = $this->buildXml($urls);

        return response($xml, 200, [
            'Content-Type' => 'application/xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function urlEntry(string $loc, string $lastmod, string $changefreq, float $priority): array
    {
        return [
            'loc' => $loc,
            'lastmod' => $lastmod,
            'changefreq' => $changefreq,
            'priority' => $priority,
        ];
    }

    private function buildXml(array $urls): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">',
        ];

        foreach ($urls as $u) {
            $loc = $this->escapeXml($u['loc']);
            $lines[] = '  <url>';
            $lines[] = "    <loc>{$loc}</loc>";
            $lines[] = "    <lastmod>{$u['lastmod']}</lastmod>";
            $lines[] = "    <changefreq>{$u['changefreq']}</changefreq>";
            $lines[] = "    <priority>{$u['priority']}</priority>";
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';
        return implode("\n", $lines);
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
