<?php

namespace Tests\Feature;

use App\Classes\RcnApi\Entities\InstructionTranslation;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class December2026RequirementsTest extends TestCase
{
    #[Test]
    public function home_and_footer_translations_are_updated_in_english_and_spanish()
    {
        $en = json_decode(file_get_contents(resource_path('lang/en.json')), true);
        $es = json_decode(file_get_contents(resource_path('lang/es.json')), true);

        $this->assertIsArray($en, 'en.json must be valid JSON');
        $this->assertIsArray($es, 'es.json must be valid JSON');

        // HU-01 Home Screen
        $this->assertSame('WhatNow Messages Platform', $en['landing']['head_title']);
        $this->assertSame('IFRC National Society', $en['landing']['head_1']);
        $this->assertSame('Prepare Messages', $en['landing']['head_2']);
        $this->assertStringContainsString(
            "Localized and timely safety tip messages helping people know what to do in the face of hazards.",
            $en['landing']['head_text']
        );
        $this->assertStringContainsString(
            "Based on the IFRC's Public Awareness and Public Education (PAPE) resource.",
            $en['landing']['head_text']
        );

        // HU-01 Footer
        $this->assertSame('WhatNow Messages', $en['landing']['footer']['subtitle_1']);
        $footerEn = implode(' ', [
            $en['landing']['footer']['text_1'],
            $en['landing']['footer']['text_2'],
            $en['landing']['footer']['text_3'],
        ]);
        $this->assertSame(
            'The WhatNow Messages platform provides access to IFRC National Society Preparedness Messages that provide localized safety tip guidance so people can safely act before, during, and after a disaster.',
            $footerEn
        );

        // Spanish equivalents
        $this->assertSame('WhatNow Messages Platform', $es['landing']['head_title']);
        $this->assertSame('WhatNow Messages', $es['landing']['footer']['subtitle_1']);
        $this->assertNotEmpty($es['landing']['head_text']);
        $this->assertNotEmpty($es['landing']['footer']['text_1']);

        // HU-02 & HU-07 Stages
        foreach (['before', 'during', 'after'] as $stage) {
            $this->assertArrayHasKey($stage, $en['stages']);
            $this->assertArrayHasKey($stage, $es['stages']);
            $this->assertArrayHasKey($stage, $en['content']['edit_whatnow']);
            $this->assertArrayHasKey($stage, $es['content']['edit_whatnow']);
            $this->assertArrayHasKey("{$stage}_extra", $en['content']['edit_whatnow']);
            $this->assertArrayHasKey("{$stage}_extra", $es['content']['edit_whatnow']);
        }

        // Migrated message publish selection UI keys
        foreach ([
            'max_published_key_messages_reached',
            'migrated_messages_banner',
            'publish_message_toggle',
            'message_published_badge',
            'message_unpublished_badge',
            'published_counter',
            'unpublished_messages_note',
        ] as $key) {
            $this->assertNotEmpty($en['content']['edit_whatnow'][$key] ?? null, "Missing EN key: {$key}");
            $this->assertNotEmpty($es['content']['edit_whatnow'][$key] ?? null, "Missing ES key: {$key}");
        }

        // HU-06 Info pop-ups preserved
        $this->assertNotEmpty($en['content']['edit_whatnow']['safety_tool']);
        $this->assertNotEmpty($en['content']['edit_whatnow']['supporting_tool']);
        $this->assertNotEmpty($es['content']['edit_whatnow']['safety_tool']);
        $this->assertNotEmpty($es['content']['edit_whatnow']['supporting_tool']);
    }

    #[Test]
    public function event_stages_follow_before_during_after_then_drr_order()
    {
        $this->assertSame([
            'before',
            'during',
            'after',
            'assess_and_plan',
            'mitigate_risk',
            'prepare_to_respond',
        ], InstructionTranslation::EVENT_STAGES);
    }

    #[Test]
    public function validation_rejects_more_than_10_published_safety_tip_messages_per_stage()
    {
        $elevenMessages = array_fill(0, 11, [
            'title' => 'Safety tip',
            'content' => ['Supporting line'],
        ]);

        $validator = validator([
            'countryCode' => 'USA',
            'eventType' => 'Earthquake',
            'translations' => [
                [
                    'lang' => 'en',
                    'title' => 'Earthquake Messages',
                    'description' => 'Safety guidance',
                    'webUrl' => 'https://example.org',
                    'stages' => [
                        'before' => $elevenMessages,
                    ],
                ],
            ],
        ], $this->stageValidationRules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('translations.0.stages.before', $validator->errors()->toArray());
    }

    #[Test]
    public function validation_allows_more_than_10_migrated_messages_when_at_most_10_are_published()
    {
        $migratedMessages = array_merge(
            array_fill(0, 10, [
                'title' => 'Selected Safety Tip',
                'published' => true,
                'content' => ['1', '2', '3', '4', '5'],
            ]),
            array_fill(0, 14, [
                'title' => 'Preserved Unpublished Tip',
                'published' => false,
                'content' => ['1', '2', '3', '4', '5', '6'],
            ])
        );

        $validator = validator([
            'translations' => [
                [
                    'stages' => [
                        'before' => $migratedMessages,
                    ],
                ],
            ],
        ], $this->stageValidationRules());

        $this->assertFalse($validator->fails());
    }

    #[Test]
    public function validation_rejects_migrated_stage_when_more_than_10_messages_are_marked_published()
    {
        $migratedMessages = array_merge(
            array_fill(0, 11, [
                'title' => 'Selected Safety Tip',
                'published' => true,
                'content' => ['Supporting line'],
            ]),
            array_fill(0, 13, [
                'title' => 'Preserved Unpublished Tip',
                'published' => false,
                'content' => ['Supporting line'],
            ])
        );

        $validator = validator([
            'translations' => [
                [
                    'stages' => [
                        'before' => $migratedMessages,
                    ],
                ],
            ],
        ], $this->stageValidationRules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('translations.0.stages.before', $validator->errors()->toArray());
    }

    #[Test]
    public function validation_rejects_more_than_5_supporting_messages_per_published_safety_tip()
    {
        $validator = validator([
            'countryCode' => 'USA',
            'eventType' => 'Earthquake',
            'translations' => [
                [
                    'lang' => 'en',
                    'title' => 'Earthquake Messages',
                    'description' => 'Safety guidance',
                    'webUrl' => 'https://example.org',
                    'stages' => [
                        'during' => [
                            [
                                'title' => 'Drop, Cover, Hold On',
                                'published' => true,
                                'content' => ['1', '2', '3', '4', '5', '6'],
                            ],
                        ],
                    ],
                ],
            ],
        ], $this->stageValidationRules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('translations.0.stages.during', $validator->errors()->toArray());
    }

    #[Test]
    public function validation_accepts_up_to_10_safety_tips_with_up_to_5_supporting_messages_each()
    {
        $tenMessages = array_fill(0, 10, [
            'title' => 'Safety tip',
            'published' => true,
            'content' => ['1', '2', '3', '4', '5'],
        ]);

        $validator = validator([
            'translations' => [
                [
                    'stages' => [
                        'before' => $tenMessages,
                        'during' => $tenMessages,
                        'after' => $tenMessages,
                    ],
                ],
            ],
        ], $this->stageValidationRules());

        $this->assertFalse($validator->fails());
    }

    private function stageValidationRules(): array
    {
        return [
            'translations.*.stages' => 'nullable|array',
            'translations.*.stages.*' => [
                'nullable',
                'array',
                InstructionTranslation::publishedKeyMessagesLimitRule(),
                InstructionTranslation::supportingMessagesLimitRule(),
            ],
            'translations.*.stages.*.*.published' => 'sometimes|boolean',
            'translations.*.stages.*.*.content' => 'nullable|array',
        ];
    }
}
