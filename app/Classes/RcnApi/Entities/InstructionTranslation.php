<?php

namespace App\Classes\RcnApi\Entities;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;

class InstructionTranslation implements \JsonSerializable, Arrayable
{
    const EVENT_STAGES = [
        'before',
        'during',
        'after',
        'assess_and_plan',
        'mitigate_risk',
        'prepare_to_respond',
    ];

    const MAX_KEY_MESSAGES_PER_STAGE = 10;

    const MAX_SUPPORTING_MESSAGES_PER_KEY_MESSAGE = 5;

    public static function isMessagePublished($message): bool
    {
        if (! is_array($message) || ! array_key_exists('published', $message)) {
            return true;
        }

        return filter_var($message['published'], FILTER_VALIDATE_BOOLEAN);
    }

    public static function publishedKeyMessagesLimitRule(): \Closure
    {
        return function ($attribute, $value, $fail) {
            if (! is_array($value)) {
                return;
            }

            $publishedCount = 0;
            foreach ($value as $message) {
                if (self::isMessagePublished($message)) {
                    $publishedCount++;
                }
            }

            if ($publishedCount > self::MAX_KEY_MESSAGES_PER_STAGE) {
                $fail('Each stage may have at most ' . self::MAX_KEY_MESSAGES_PER_STAGE . ' published Safety Tip Messages.');
            }
        };
    }

    public static function supportingMessagesLimitRule(): \Closure
    {
        return function ($attribute, $value, $fail) {
            if (! is_array($value)) {
                return;
            }

            foreach ($value as $message) {
                if (! self::isMessagePublished($message)) {
                    continue;
                }

                if (isset($message['content']) && is_array($message['content']) && count($message['content']) > self::MAX_SUPPORTING_MESSAGES_PER_KEY_MESSAGE) {
                    $fail('Each published Safety Tip Message may contain at most ' . self::MAX_SUPPORTING_MESSAGES_PER_KEY_MESSAGE . ' supporting messages.');

                    return;
                }
            }
        };
    }


    protected $id;


    protected $lang;


    protected $webUrl;


    protected $title;


    protected $description;




    protected $stages;


    protected $createdAt = null;


    protected $published;


    public static function createFromRequest(array $array)
    {
        $translation = new self();
        $translation->lang = $array['lang'];
        $translation->webUrl = $array['webUrl'];
        $translation->title = $array['title'];
        $translation->description = $array['description'];
        $translation->stages = new Collection($array['stages']);
        return $translation;
    }


    public static function createFromResponse(array $array)
    {
        $translation = new self();

        $translation->id = $array['id'];
        $translation->lang = $array['lang'];
        $translation->webUrl = $array['webUrl'];
        $translation->title = $array['title'];
        $translation->description = $array['description'];
        $translation->stages = new Collection($array['stages']);
        $translation->createdAt = new \DateTimeImmutable($array['createdAt']);
        $translation->published = $array['published'];
        return $translation;
    }


    public function getId(): int
    {
        return $this->id;
    }


    public function getLang(): string
    {
        return $this->lang;
    }


    public function getWebUrl(): ?string
    {
        return $this->webUrl;
    }


    public function getTitle(): ?string
    {
        return $this->title;
    }


    public function getDescription(): ?string
    {
        return $this->description;
    }


    public function getStages(): Collection
    {
        return $this->stages;
    }


    public function getCreatedAt()
    {
        return $this->createdAt;
    }


    public function getPublished()
    {
        return $this->published;
    }


    public function isPublished(): bool
    {
        return $this->published;
    }


    public function toArray()
    {
        return [
            'id' => $this->id,
            'lang' => $this->lang,
            'webUrl' => $this->webUrl,
            'title' => $this->title,
            'description' => $this->description,
            'stages' => $this->stages->toArray(),
            'created_at' => $this->createdAt->format('c'),
            'published' => $this->published
        ];
    }


    public function jsonSerialize(): array
    {
        return [
            'lang' => $this->lang,
            'webUrl' => $this->webUrl,
            'title' => $this->title,
            'description' => $this->description,
            'stages' => $this->stages
        ];
    }
}
