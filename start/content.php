<?php
/**
 * Everything you edit week to week lives here.
 * The page (index.php) reads this file on every request — no build step, no cache to clear.
 *
 * Lines marked  // ← REPLACE  are placeholders you need to fill before going live.
 */

return [

    // ── Links ────────────────────────────────────────────────────────────
    'youtube_url'   => 'https://www.youtube.com/@tfl.thefinalleap',
    'instagram_url' => 'https://www.instagram.com/tfl.thefinalleap/',   // ← REPLACE if your handle differs

    // ── Block 1: 90-day roadmap ─────────────────────────────────────────
    // Where the roadmap lives. Upload the PDF next to this file (start/roadmap.pdf)
    // or point to a Notion / Google Drive link instead.
    'roadmap_url'   => 'https://thefinalleap.top/start/roadmap.pdf',   // ← REPLACE
    'mail_from'     => 'The Final Leap <roadmap@thefinalleap.top>',     // must be a mailbox on your domain
    'send_email'    => true,   // set false if your host blocks PHP mail(); emails are still saved

    // ── Block 2: free live classes ──────────────────────────────────────
    // Sessions run every Sat + Sun, 7:00–8:30 pm IST. The page works out the next
    // date by itself; add the title for each date here. Dates with no title show
    // "Topic announced Friday".
    'sessions' => [
        '2026-10-31' => 'Session title for Sat 31 Oct',   // ← REPLACE
        '2026-11-01' => 'Session title for Sun 1 Nov',    // ← REPLACE
    ],

    // ── Block 3: AI Job-Ready Sprint ────────────────────────────────────
    'sprint' => [
        'what'       => 'A guided sprint where you build real AI projects with a small cohort, get code reviews, and finish with portfolio work you can show in interviews.',  // ← REPLACE with your exact description
        'points'     => [                                              // ← REPLACE / trim
            'Build and ship end-to-end AI projects',
            'Weekly live reviews of your code',
            'Finish with a portfolio and a project write-up',
        ],
        'starts'     => '',      // e.g. '2026-11-16'                  ← REPLACE
        'ends'       => '',      // e.g. '2026-12-13'                  ← REPLACE
        'signup_url' => '',      // e.g. Google Form / Tally link      ← REPLACE (empty = "Sign-ups open soon")
    ],

    // ── Block 4: Free Leap Friday ───────────────────────────────────────
    // Update every Friday: change 'updated' and swap the items.
    // The four below are real, free courses — kept only as a working example.
    'courses' => [
        'updated' => '2026-10-23',
        'items'   => [
            ['title' => 'LLM Course',                       'by' => 'Hugging Face',      'url' => 'https://huggingface.co/learn/llm-course'],
            ['title' => 'Practical Deep Learning for Coders','by' => 'fast.ai',           'url' => 'https://course.fast.ai/'],
            ['title' => 'Machine Learning Crash Course',     'by' => 'Google',            'url' => 'https://developers.google.com/machine-learning/crash-course'],
            ['title' => 'Short courses on GenAI',            'by' => 'DeepLearning.AI',   'url' => 'https://www.deeplearning.ai/short-courses/'],
        ],
    ],
];
