<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Filter-Metadaten für Katalog und /events (Venues, Event-Filter, Kategorien).
 */
class Orbance_Event_Filters {

    /**
     * @param array|null $payload
     * @param array      $events
     * @return array<int, array{id: string, name: string}>
     */
    public static function venues($payload, array $events) {
        $venues = array();

        if (!empty($payload['filters']['venues']) && is_array($payload['filters']['venues'])) {
            foreach ($payload['filters']['venues'] as $venue) {
                if (!is_array($venue) || empty($venue['id']) || empty($venue['name'])) {
                    continue;
                }

                $id = (string) $venue['id'];
                $venues[$id] = array(
                    'id'   => $id,
                    'name' => (string) $venue['name'],
                );
            }
        }

        if (!empty($venues)) {
            return array_values($venues);
        }

        foreach ($events as $event) {
            if (!is_array($event) || empty($event['venue']['id']) || empty($event['venue']['name'])) {
                continue;
            }

            $id = (string) $event['venue']['id'];

            if (!isset($venues[$id])) {
                $venues[$id] = array(
                    'id'   => $id,
                    'name' => (string) $event['venue']['name'],
                );
            }
        }

        return array_values($venues);
    }

    /**
     * @param array|null $payload
     * @param array      $events
     * @return array
     */
    public static function tag_groups($payload, array $events) {
        $groups = array();

        if (!empty($payload['filters']['tag_groups']) && is_array($payload['filters']['tag_groups'])) {
            foreach ($payload['filters']['tag_groups'] as $group) {
                if (!is_array($group) || empty($group['id']) || empty($group['tags']) || !is_array($group['tags'])) {
                    continue;
                }

                $groups[] = $group;
            }
        }

        if (!empty($groups)) {
            return $groups;
        }

        return self::tag_groups_from_events($events);
    }

    /**
     * Kategorien für den Filter-Dialog. Leer, wenn weniger als zwei Keys (wie Ticketshop).
     *
     * @param array|null $payload
     * @param array      $events
     * @return array<int, array{key: string, name: string}>
     */
    public static function categories($payload, array $events) {
        $by_key = array();

        if (!empty($payload['categories']) && is_array($payload['categories'])) {
            foreach ($payload['categories'] as $row) {
                if (!is_array($row) || empty($row['key'])) {
                    continue;
                }

                $key  = (string) $row['key'];
                $name = isset($row['name']) ? (string) $row['name'] : $key;
                $by_key[$key] = array(
                    'key'  => $key,
                    'name' => Orbance_Event_Category::label($key, $name),
                );
            }
        }

        $used = array();

        foreach ($events as $event) {
            if (!is_array($event)) {
                continue;
            }

            $key = self::event_category_key($event);
            $used[$key] = true;

            if (isset($by_key[$key])) {
                continue;
            }

            $name = isset($event['category']) ? (string) $event['category'] : $key;
            $by_key[$key] = array(
                'key'  => $key,
                'name' => Orbance_Event_Category::label($key, $name),
            );
        }

        $out = array();

        foreach ($by_key as $key => $row) {
            if (isset($used[$key])) {
                $out[] = $row;
            }
        }

        if (count($out) < 2) {
            return array();
        }

        return $out;
    }

    /**
     * @param array $event
     * @return string
     */
    public static function event_category_key(array $event) {
        if (!empty($event['category_key']) && is_string($event['category_key'])) {
            return $event['category_key'];
        }

        $category = isset($event['category']) ? trim((string) $event['category']) : '';

        return $category !== '' ? $category : 'other';
    }

    /**
     * Data-Attribute für clientseitiges Filtern.
     *
     * @param array $event
     * @return array{category: string, title: string, starts: string, venue_id: string, tag_ids: string, sessions: string}
     */
    public static function item_data(array $event) {
        $tag_ids = array();

        if (!empty($event['filter_tags']) && is_array($event['filter_tags'])) {
            foreach ($event['filter_tags'] as $tag) {
                if (is_array($tag) && !empty($tag['id'])) {
                    $tag_ids[] = (string) $tag['id'];
                }
            }
        }

        $starts   = isset($event['starts_at']) ? (string) $event['starts_at'] : '';
        $ends     = isset($event['ends_at']) ? (string) $event['ends_at'] : '';
        $sessions = array();

        if (!empty($event['sessions']) && is_array($event['sessions'])) {
            foreach ($event['sessions'] as $session) {
                if (!is_array($session)) {
                    continue;
                }

                $sessions[] = array(
                    'starts_at' => isset($session['starts_at']) ? (string) $session['starts_at'] : '',
                    'ends_at'   => isset($session['ends_at']) ? (string) $session['ends_at'] : '',
                );
            }
        }

        if (empty($sessions)) {
            $sessions[] = array(
                'starts_at' => $starts,
                'ends_at'   => $ends,
            );
        }

        $encoded = wp_json_encode($sessions);

        return array(
            'category' => self::event_category_key($event),
            'title'    => isset($event['title']) ? (string) $event['title'] : '',
            'starts'   => $starts,
            'venue_id' => !empty($event['venue']['id']) ? (string) $event['venue']['id'] : '',
            'tag_ids'  => implode(',', $tag_ids),
            'sessions' => is_string($encoded) ? $encoded : '[]',
        );
    }

    /**
     * @param array $events
     * @return array
     */
    private static function tag_groups_from_events(array $events) {
        $by_id = array();

        foreach ($events as $event) {
            if (!is_array($event) || empty($event['filter_tags']) || !is_array($event['filter_tags'])) {
                continue;
            }

            foreach ($event['filter_tags'] as $tag) {
                if (!is_array($tag) || empty($tag['id']) || empty($tag['name'])) {
                    continue;
                }

                $group_id = !empty($tag['group_id']) ? (string) $tag['group_id'] : '';

                if ($group_id === '') {
                    continue;
                }

                if (!isset($by_id[$group_id])) {
                    $by_id[$group_id] = array(
                        'id'             => $group_id,
                        'name'           => !empty($tag['group_name']) ? (string) $tag['group_name'] : $group_id,
                        'selection_mode' => 'multi',
                        'tags'           => array(),
                    );
                }

                $tag_id = (string) $tag['id'];

                if (!isset($by_id[$group_id]['tags'][$tag_id])) {
                    $by_id[$group_id]['tags'][$tag_id] = array(
                        'id'   => $tag_id,
                        'name' => (string) $tag['name'],
                    );
                }
            }
        }

        $out = array();

        foreach ($by_id as $group) {
            $group['tags'] = array_values($group['tags']);
            $out[]         = $group;
        }

        return $out;
    }
}
