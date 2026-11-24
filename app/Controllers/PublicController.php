<?php

declare(strict_types=1);

namespace App\Controllers;

/**
 * Renders the public AIWise landing page.
 */
class PublicController
{
    public function home(): void
    {
        $modules = db()->query(
            'SELECT id, module_number, slug, title, subtitle, description, icon_key
             FROM modules
             WHERE is_published = 1
             ORDER BY module_number ASC'
        )->fetchAll();

        view('public/home', [
            'pageTitle' => 'AIWise — AI Literacy and Responsible Use Learning Hub',
            'modules' => $modules,
        ], 'public');
    }
}
