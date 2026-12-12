<?php
namespace Tickloom\PromoBars {
    final class Shared_Campaign {
        public const UNICODE_DRAFT_NAMES = true;
        public static array $drafts = [];
        public static bool $fail = false;
        public static bool $available = true;

        public static function can_create(): bool { return self::$available; }
        public static function draft(string $timer, string $name, int $popup): int {
            if (self::$fail) throw new \TypeError('Synthetic failure');
            self::$drafts[] = [$timer, $name, $popup];
            return 82;
        }
        public static function edit_url(int $id): string { return ''; }
    }
}

namespace Tickloom\Popups {
    final class Shared_Campaign {
        public const UNICODE_DRAFT_NAMES = true;
        public static array $drafts = [];
        public static bool $retain = false;

        public static function can_create(): bool { return true; }
        public static function draft(string $timer, string $name): int {
            self::$drafts[81] = [$timer, $name];
            return 81;
        }
        public static function choices(string $timer): array { return []; }
        public static function uses_deadline(int $id, string $timer): bool { return 83 === $id && 'shared' === $timer; }
        public static function edit_url(int $id): string { return ''; }
        public static function discard_new_draft(int $id, string $timer): void {
            if (!self::$retain && $timer === (self::$drafts[$id][0] ?? null)) unset(self::$drafts[$id]);
        }
    }
}

namespace {
    use Tickloom\Popups\Shared_Campaign as Popup;
    use Tickloom\PromoBars\Shared_Campaign as Bar;

    function get_post_status($id) { return isset(Popup::$drafts[$id]) ? 'draft' : false; }

    $previous = [$options, $_POST, $_SERVER['REQUEST_METHOD'], $nonce, $admin];
    $options['easy_countdown_timers'] = [
        'shared' => ['deadline' => gmdate('Y-m-d\TH:i:s', time() + 3600), 'tz' => 'UTC'],
        'past' => ['deadline' => '2000-01-01T00:00:00', 'tz' => 'UTC'],
    ];
    $request = ['timer_id' => 'shared', 'draft_name' => str_repeat('ż', 160), 'linked_popup' => 'new'];
    $create = static function (array $input): string {
        $_POST = $input;
        try {
            Email_Countdown_Timer_Campaign::create();
        } catch (ECD_Test_Stop $stop) {
            return $stop->getMessage();
        }
        throw new RuntimeException('Draft request did not terminate');
    };
    $_SERVER['REQUEST_METHOD'] = 'GET';
    ok(str_contains($create($request), 'You cannot create') && !Popup::$drafts, 'shared draft requests require POST');
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $admin = false;
    ok(str_contains($create($request), 'You cannot create') && !Popup::$drafts, 'shared drafts require an administrator');
    $admin = true;
    $nonce = false;
    ok($create($request) === 'nonce' && !Popup::$drafts, 'shared drafts verify a nonce before writes');
    $nonce = true;
    Bar::$available = false;
    ok(str_contains($create($request), 'You cannot create') && !Popup::$drafts, 'an unavailable bar companion prevents popup creation');
    Bar::$available = true;
    foreach (['past', 'unknown', 'Shared'] as $timer) {
        ok(str_contains($create(['timer_id' => $timer] + $request), 'unavailable'), 'shared drafts reject an ineligible timer');
    }
    ok(str_contains($create(['linked_popup' => '99'] + $request), 'could not be created') && !Bar::$drafts, 'mismatched popups cannot be linked');
    ok(str_contains($create(['draft_name' => $request['draft_name'].'ż'] + $request), '160 characters') && !Popup::$drafts, 'shared draft title limit counts characters');
    ok(str_starts_with($create($request), 'redirect:') && Bar::$drafts === [['shared', $request['draft_name'], 81]]
        && Popup::$drafts === [81 => ['shared', $request['draft_name']]], 'localized titles reach both companion drafts unchanged');
    Popup::$drafts = [];
    Bar::$fail = true;
    ok(str_contains($create($request), 'could not be created') && !Popup::$drafts, 'a companion type failure rolls back the newly created popup');
    Popup::$retain = true;
    ok(str_contains($create($request), 'linked popup remains') && isset(Popup::$drafts[81]), 'an incomplete rollback tells the admin about the retained popup');
    Popup::$drafts[83] = ['shared', 'Previously created'];
    ok(str_contains($create(['linked_popup' => '83'] + $request), 'could not be created') && isset(Popup::$drafts[83]), 'a failed bar never cleans up an existing popup');
    [$options, $_POST, $_SERVER['REQUEST_METHOD'], $nonce, $admin] = $previous;
}
