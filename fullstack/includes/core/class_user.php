<?php

class User {

    public static function user_info($user_id) {
        $q = DB::query("
            SELECT user_id, village_id, access, first_name, last_name, email, phone, updated, last_login, plot_ids
            FROM users
            WHERE user_id = '".$user_id."'
            LIMIT 1;
        ") or die(DB::error());

        if ($row = DB::fetch_row($q)) {
            return [
                'id' => (int)$row['user_id'],
                'village_id' => (int)$row['village_id'],
                'access' => (int)$row['access'],
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'plot_ids' => $row['plot_ids'],
                'updated' => date('Y/m/d', $row['updated']),
                'last_login' => date('Y/m/d H:i', $row['last_login'])
            ];
        }
        return [];
    }

    public static function users_list($d = []) {
        $search = isset($d['search']) && trim($d['search']) ? trim($d['search']) : '';
        $offset = isset($d['offset']) && is_numeric($d['offset']) ? $d['offset'] : 0;
        $limit = 20;
        $items = [];

        $where = [];
        if ($search) {
            $where[] = "(first_name LIKE '%".$search."%' 
                     OR last_name LIKE '%".$search."%' 
                     OR email LIKE '%".$search."%' 
                     OR phone LIKE '%".$search."%')";
        }
        $where_sql = $where ? "WHERE " . implode(" AND ", $where) : "";

        $q = DB::query("
            SELECT user_id, village_id, access, first_name, last_name, email, phone, updated, last_login, plot_ids
            FROM users
            $where_sql
            ORDER BY user_id ASC
            LIMIT $offset, $limit;
        ") or die(DB::error());

        while ($row = DB::fetch_row($q)) {
            $items[] = [
                'id' => (int)$row['user_id'],
                'village_id' => (int)$row['village_id'],
                'access' => (int)$row['access'],
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'plot_ids' => $row['plot_ids'],
                'updated' => date('Y/m/d', $row['updated']),
                'last_login' => date('Y/m/d H:i', $row['last_login'])
            ];
        }

        $q = DB::query("SELECT count(*) as cnt FROM users $where_sql;") or die(DB::error());
        $count = ($row = DB::fetch_row($q)) ? $row['cnt'] : 0;

        $url = 'users?';
        if ($search) $url .= '&search='.$search;
        paginator($count, $offset, $limit, $url, $paginator);

        return ['items' => $items, 'paginator' => $paginator];
    }

    public static function users_fetch($d = []) {
        $info = self::users_list($d);
        HTML::assign('users', $info['items']);
        return [
            'html' => HTML::fetch('./partials/users_table.html'),
            'paginator' => $info['paginator']
        ];
    }

    public static function user_edit_window($d = []) {
        $user_id = isset($d['user_id']) && is_numeric($d['user_id']) ? $d['user_id'] : 0;
        $user = self::user_info($user_id);

        if (!$user) {
            $user = [
                'id' => 0,
                'first_name' => '',
                'last_name' => '',
                'email' => '',
                'phone' => '',
                'plot_ids_str' => '',
                'plot_ids_array' => []
            ];
        }

        HTML::assign('user', $user);
        return ['html' => HTML::fetch('./partials/users_edit.html')];
    }

    public static function user_edit_update($d = []) {
        $user_id = isset($d['user_id']) && is_numeric($d['user_id']) ? $d['user_id'] : 0;
        $first_name = trim($d['first_name'] ?? '');
        $last_name = trim($d['last_name'] ?? '');
        $email = trim($d['email'] ?? '');
        $phone = trim($d['phone'] ?? '');
        $access = isset($d['access']) && is_numeric($d['access']) ? $d['access'] : 0;
        $village_id = isset($d['village_id']) && is_numeric($d['village_id']) ? $d['village_id'] : 0;
        $plots_str = trim($d['plots'] ?? '');

        if ($user_id) {
            DB::query("
                UPDATE users SET
                    first_name = '".$first_name."',
                    last_name = '".$last_name."',
                    email = '".$email."',
                    phone = '".$phone."',
                    access = '".$access."',
                    village_id = '".$village_id."',
                    plot_ids = '".$plots_str."',
                    updated = '".Session::$ts."'
                WHERE user_id = '".$user_id."'
                LIMIT 1;
            ") or die(DB::error());
        } else {
            DB::query("
                INSERT INTO users (village_id, access, first_name, last_name, email, phone, plot_ids, updated)
                VALUES (
                    '".$village_id."',
                    '".$access."',
                    '".$first_name."',
                    '".$last_name."',
                    '".$email."',
                    '".$phone."',
                    '".$plots_str."',
                    '".Session::$ts."'
                );
            ") or die(DB::error());
        }

        return self::users_fetch();
    }

    public static function user_delete($d = []) {
        $user_id = isset($d['user_id']) && is_numeric($d['user_id']) ? $d['user_id'] : 0;
        if ($user_id) {
            DB::query("DELETE FROM users WHERE user_id = '".$user_id."' LIMIT 1;") or die(DB::error());
        }
        return self::users_fetch();
    }
}


