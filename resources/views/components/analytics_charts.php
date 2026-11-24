<?php
/**
 * Shared Pure CSS/SVG Analytics Component (Light & Dark Theme Aware)
 * Expects $analytics from SurveyService::getAggregatedAnalytics().
 */
$modStats = $analytics['module_stats'] ?? [];
$preMeans = $analytics['pre_means'] ?? ['behavioral' => 0, 'cognitive' => 0, 'emotional' => 0, 'literacy' => 0];
$postMeans = $analytics['post_means'] ?? ['behavioral' => 0, 'cognitive' => 0, 'emotional' => 0, 'literacy' => 0];
$usageMap = $analytics['usage_breakdown'] ?? [];
$maxUsage = max(1, (int) (!empty($usageMap) ? max($usageMap) : 1));
?>
<div class="charts-grid mb-2">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <?= aiwise_icon('file-bar-chart', 'icon-svg icon-sm') ?>
                <span>Module Completion &amp; Pass Rates</span>
            </h3>
            <span class="text-small text-muted"><?= (int) ($analytics['student_count'] ?? 0) ?> Active Students</span>
        </div>

        <div class="chart-legend mb-2">
            <span><i class="legend-dot" style="background: var(--brand-blue);"></i>Module Completion %</span>
            <span><i class="legend-dot" style="background: var(--brand-orange);"></i>Assessment Passed %</span>
        </div>

        <?php if ($modStats === []): ?>
            <p class="text-small text-muted">No published modules available yet.</p>
        <?php else: ?>
            <div class="chart-bar-group">
                <?php foreach ($modStats as $ms): ?>
                    <div class="chart-bar-row">
                        <div class="chart-bar-meta">
                            <strong>M<?= (int) $ms['module_number'] ?>: <?= e($ms['title']) ?></strong>
                            <span><?= e(number_format((float) $ms['completion_rate'], 0)) ?>% / <?= e(number_format((float) $ms['pass_rate'], 0)) ?>%</span>
                        </div>
                        <div class="chart-dual-track">
                            <div class="progress-track" title="Module completion: <?= (float) $ms['completion_rate'] ?>%">
                                <div class="progress-fill" style="width: <?= (float) $ms['completion_rate'] ?>%;"></div>
                            </div>
                            <div class="progress-track" title="Assessment passed: <?= (float) $ms['pass_rate'] ?>%">
                                <div class="progress-fill" style="width: <?= (float) $ms['pass_rate'] ?>%; background: var(--brand-orange);"></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <?= aiwise_icon('sparkles', 'icon-svg icon-sm') ?>
                <span>Pre vs. Post Engagement &amp; AI Usage</span>
            </h3>
            <span class="text-small text-muted">Pre: <?= (int) ($analytics['pre_count'] ?? 0) ?> &bull; Post: <?= (int) ($analytics['post_count'] ?? 0) ?></span>
        </div>

        <div class="chart-legend mb-2">
            <span><i class="legend-dot" style="background: var(--text-muted);"></i>Pre-Test Mean</span>
            <span><i class="legend-dot" style="background: var(--success);"></i>Post-Test Mean</span>
        </div>

        <?php
        $dims = [
            ['label' => 'Behavioral Engagement (/5.0)', 'pre' => (float) $preMeans['behavioral'], 'post' => (float) $postMeans['behavioral'], 'max' => 5.0, 'unit' => ''],
            ['label' => 'Cognitive Engagement (/5.0)', 'pre' => (float) $preMeans['cognitive'], 'post' => (float) $postMeans['cognitive'], 'max' => 5.0, 'unit' => ''],
            ['label' => 'Emotional Engagement (/5.0)', 'pre' => (float) $preMeans['emotional'], 'post' => (float) $postMeans['emotional'], 'max' => 5.0, 'unit' => ''],
            ['label' => 'AI Literacy Diagnostic (%)', 'pre' => (float) $preMeans['literacy'], 'post' => (float) $postMeans['literacy'], 'max' => 100.0, 'unit' => '%'],
        ];
        ?>
        <div class="chart-bar-group mb-2">
            <?php foreach ($dims as $d): ?>
                <?php
                $prePct = $d['max'] > 0 ? min(100, round(($d['pre'] / $d['max']) * 100, 1)) : 0;
                $postPct = $d['max'] > 0 ? min(100, round(($d['post'] / $d['max']) * 100, 1)) : 0;
                ?>
                <div class="chart-bar-row">
                    <div class="chart-bar-meta">
                        <span><?= e($d['label']) ?></span>
                        <strong><?= e((string) $d['pre']) ?><?= e($d['unit']) ?> &rarr; <?= e((string) $d['post']) ?><?= e($d['unit']) ?></strong>
                    </div>
                    <div class="chart-dual-track">
                        <div class="progress-track">
                            <div class="progress-fill" style="width: <?= $prePct ?>%; background: var(--text-muted);"></div>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill success" style="width: <?= $postPct ?>%;"></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="border-top: 1px solid var(--border); padding-top: 0.75rem;">
            <div class="text-small mb-1"><strong>Reported Generative AI Usage Frequency</strong></div>
            <?php foreach ($usageMap as $freqLabel => $cnt): ?>
                <?php $w = $maxUsage > 0 ? round(($cnt / $maxUsage) * 100, 1) : 0; ?>
                <div class="chart-bar-meta" style="margin-bottom: 0.25rem;">
                    <span><?= e((string) $freqLabel) ?></span>
                    <strong><?= (int) $cnt ?></strong>
                </div>
                <div class="progress-track" style="height: 6px; margin-bottom: 0.4rem;">
                    <div class="progress-fill" style="width: <?= $w ?>%;"></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
