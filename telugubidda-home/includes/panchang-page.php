<?php
/**
 * The /panchangam/ page: a day's full panchangam (with end times and the day's
 * inauspicious periods) for a chosen city, and a month calendar with festivals.
 * Shortcode: [telugubidda_panchangam]. Built on includes/panchang.php.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ------------------------------------------------------------ places */

function tb_pc_cities() {
    return array( // key => [name, lat, lon, IANA time zone]
        'hyderabad'     => array('హైదరాబాద్', 17.385, 78.4867, 'Asia/Kolkata'),
        'vijayawada'    => array('విజయవాడ', 16.5062, 80.648, 'Asia/Kolkata'),
        'visakhapatnam' => array('విశాఖపట్నం', 17.6868, 83.2185, 'Asia/Kolkata'),
        'tirupati'      => array('తిరుపతి', 13.6288, 79.4192, 'Asia/Kolkata'),
        'warangal'      => array('వరంగల్', 17.9689, 79.5941, 'Asia/Kolkata'),
        'bengaluru'     => array('బెంగళూరు', 12.9716, 77.5946, 'Asia/Kolkata'),
        'chennai'       => array('చెన్నై', 13.0827, 80.2707, 'Asia/Kolkata'),
        'new-jersey'    => array('న్యూజెర్సీ (అమెరికా)', 40.5187, -74.4121, 'America/New_York'),
        'dallas'        => array('డాలస్ (అమెరికా)', 32.7767, -96.797, 'America/Chicago'),
        'bay-area'      => array('శాన్ ఫ్రాన్సిస్కో బే ఏరియా', 37.3382, -121.8863, 'America/Los_Angeles'),
        'london'        => array('లండన్', 51.5074, -0.1278, 'Europe/London'),
        'dubai'         => array('దుబాయ్', 25.2048, 55.2708, 'Asia/Dubai'),
        'singapore'     => array('సింగపూర్', 1.3521, 103.8198, 'Asia/Singapore'),
        'sydney'        => array('సిడ్నీ', -33.8688, 151.2093, 'Australia/Sydney'),
    );
}

function tb_pc_city_key($raw = null) {
    $raw = $raw === null ? (isset($_GET['city']) ? sanitize_key(wp_unslash($_GET['city'])) : '') : $raw;
    return array_key_exists($raw, tb_pc_cities()) ? $raw : 'hyderabad';
}

/* ------------------------------------------------------------ helpers */

function tb_pc_jd_to_ts($jd) {
    return (int) round(($jd - 2440587.5) * 86400);
}

function tb_pc_ts_to_jd($ts) {
    return $ts / 86400 + 2440587.5;
}

/** "ఉ. 6:39", "రా. 9:14", "రేపు తె. 2:10" in the city's time, relative to the civil day $ymd. */
function tb_pc_time($jd, $tz, $ymd) {
    $dt = new DateTime('@' . tb_pc_jd_to_ts($jd));
    $dt->setTimezone(new DateTimeZone($tz));
    $h = (int) $dt->format('G');
    if ($h < 4) {
        $p = 'తె.';
    } elseif ($h < 12) {
        $p = 'ఉ.';
    } elseif ($h < 16) {
        $p = 'మ.';
    } elseif ($h < 19) {
        $p = 'సా.';
    } else {
        $p = 'రా.';
    }
    $s = $p . ' ' . $dt->format('g:i');
    $diff = (int) round((strtotime($dt->format('Y-m-d')) - strtotime($ymd)) / 86400);
    if ($diff === 1) {
        $s = 'రేపు ' . $s;
    } elseif ($diff > 1) {
        $s = $dt->format('j') . 'న ' . $s;
    }
    return $s;
}

/** Sidereal (Lahiri) longitudes. */
function tb_pc_sid_sun($jd) {
    return tb_pc_norm(tb_pc_sun($jd) - tb_pc_ayanamsa($jd));
}
function tb_pc_sid_moon($jd) {
    return tb_pc_norm(tb_pc_moon($jd) - tb_pc_ayanamsa($jd));
}
function tb_pc_yoga_deg($jd) {
    return tb_pc_norm(tb_pc_sid_sun($jd) + tb_pc_sid_moon($jd));
}

/** When $fn (degrees, increasing) next reaches $target, starting near $jd; $rate in °/day. */
function tb_pc_reach($fn, $target, $jd, $rate) {
    $t = $jd;
    for ($i = 0; $i < 40; $i++) {
        $d = tb_pc_norm($target - $fn($t));
        if ($d > 180) {
            $d -= 360;
        }
        if (abs($d) < 1e-7) {
            break;
        }
        $t += $d / $rate;
    }
    return $t;
}

/**
 * Pieces of an anga (tithi, nakshatra…) running between $from and $to:
 * list of [index, end JD]. $span = degrees per piece, $n = pieces in a circle.
 */
function tb_pc_segments($fn, $span, $n, $rate, $from, $to) {
    $out = array();
    $idx = (int) floor($fn($from) / $span) % $n;
    $t   = $from;
    for ($guard = 0; $guard < 6; $guard++) {
        $end   = tb_pc_reach($fn, fmod(($idx + 1) * $span, 360.0), $t + 0.2 * $span / $rate, $rate);
        $out[] = array($idx, $end);
        if ($end >= $to) {
            break;
        }
        $idx = ($idx + 1) % $n;
        $t   = $end;
    }
    return $out;
}

function tb_pc_tithi_name($i) {
    $n = tb_pc_names();
    if ($i === 14) {
        return 'పౌర్ణమి';
    }
    if ($i === 29) {
        return 'అమావాస్య';
    }
    return $n['tithi'][$i % 15];
}

function tb_pc_karana_name($k) {
    if ($k === 0) {
        return 'కింస్తుఘ్నం';
    }
    if ($k >= 57) {
        return array(57 => 'శకుని', 58 => 'చతుష్పాత్', 59 => 'నాగవం')[$k];
    }
    $m = array('బవ', 'బాలవ', 'కౌలవ', 'తైతుల', 'గరజి', 'వణిజ', 'భద్ర (విష్టి)');
    return $m[($k - 1) % 7];
}

function tb_pc_yoga_names() {
    return array('విష్కంభం','ప్రీతి','ఆయుష్మాన్','సౌభాగ్యం','శోభనం','అతిగండం','సుకర్మ','ధృతి','శూలం',
        'గండం','వృద్ధి','ధ్రువం','వ్యాఘాతం','హర్షణం','వజ్రం','సిద్ధి','వ్యతీపాతం','వరీయాన్',
        'పరిఘం','శివం','సిద్ధం','సాధ్యం','శుభం','శుక్లం','బ్రహ్మం','ఐంద్రం','వైధృతి');
}

/** New moons covering [from, to], oldest first. */
function tb_pc_new_moons($from, $to) {
    $list = array(tb_pc_new_moon($from, -1));
    while (end($list) <= $to) {
        $list[] = tb_pc_new_moon(end($list) + 2, +1);
    }
    return $list;
}

/** Amanta month for a moment, given the new-moon list: [masa index, adhika?]. */
function tb_pc_masa_at($jd, $nms) {
    for ($i = 0; $i < count($nms) - 1; $i++) {
        if ($jd >= $nms[$i] && $jd < $nms[$i + 1]) {
            $r0 = (int) floor(tb_pc_sid_sun($nms[$i]) / 30);
            $r1 = (int) floor(tb_pc_sid_sun($nms[$i + 1]) / 30);
            return array(($r0 + 1) % 12, $r0 === $r1);
        }
    }
    return array(0, false);
}

/* ------------------------------------------------------------ one day */

/** Basic per-day facts used by both the day page and the month grid. */
function tb_pc_day_core($ymd, $city, $nms) {
    $c = tb_pc_cities()[$city];
    list($y, $m, $d) = array_map('intval', explode('-', $ymd));
    $next = gmdate('Y-m-d', gmmktime(12, 0, 0, $m, $d + 1, $y));
    list($y2, $m2, $d2) = array_map('intval', explode('-', $next));
    $sr  = tb_pc_sunrise($y, $m, $d, $c[1], $c[2]);
    $ss  = tb_pc_sunrise($y, $m, $d, $c[1], $c[2], true);
    $sr2 = tb_pc_sunrise($y2, $m2, $d2, $c[1], $c[2]);
    list($masa, $adhika) = tb_pc_masa_at($sr, $nms);
    $ti = function ($jd) { return (int) floor(tb_pc_elong($jd) / 12); };
    $L  = $ss - $sr;   // day length
    $N  = $sr2 - $ss;  // night length
    return array(
        'ymd' => $ymd, 'sr' => $sr, 'ss' => $ss, 'sr2' => $sr2,
        'masa' => $masa, 'adhika' => $adhika,
        'w' => (int) gmdate('w', gmmktime(12, 0, 0, $m, $d, $y)),
        't_arun' => $ti($sr - 96 / 1440),         // అరుణోదయం (4 ghatis before sunrise)
        't_sr'   => $ti($sr),
        't_sr2'  => $ti($sr2),
        't_mid'  => $ti(($sr + $ss) / 2),        // మధ్యాహ్నం
        't_apar' => $ti($sr + 0.7 * ($ss - $sr)), // అపరాహ్ణం
        't_prad' => $ti($ss + 72 / 1440),         // ప్రదోషం (≈ 2 muhurtas after sunset)
        't_nish' => $ti(($ss + $sr2) / 2),        // నిశీథం (midnight)
        // windows: మధ్యాహ్నం (3rd fifth of the day), అపరాహ్ణం (4th fifth), ప్రదోషం (first fifth of the night)
        's_mid'  => array_map(function ($k) use ($ti, $sr, $L) { return $ti($sr + (0.4 + 0.05 * $k) * $L); }, range(0, 4)),
        'w_apar' => array($ti($sr + 0.6 * $L), $ti($sr + 0.8 * $L)),
        'w_prad' => array($ti($ss), $ti($ss + 0.2 * $N)),
        'e_apar' => array(tb_pc_elong($sr + 0.6 * $L), tb_pc_elong($sr + 0.8 * $L)), // for భద్ర (vishti)
        'e_nish' => tb_pc_elong(($ss + $sr2) / 2),
        't_3mu'  => $ti($sr + 0.2 * $L),          // 3 muhurtas after sunrise
        't_3pr'  => $ti($sr + 0.75 * $L),         // 3 prahars after sunrise
        'nk_apar'=> (int) floor(tb_pc_sid_moon($sr + 0.7 * $L) / (360 / 27)),
        'sun_sr' => tb_pc_sid_sun($sr), 'sun_sr2' => tb_pc_sid_sun($sr2),
    );
}

/** Everything shown for one day. Cached (the result never changes). */
function tb_pc_day($ymd, $city) {
    $key = 'tb_pcd_' . md5($ymd . $city) . '_v2';
    if (($c = get_transient($key)) !== false) {
        return $c;
    }
    $place = tb_pc_cities()[$city];
    $tz    = $place[3];
    list($y, $m, $d) = array_map('intval', explode('-', $ymd));
    $jd0  = tb_pc_jdn($y, $m, $d);
    $nms  = tb_pc_new_moons($jd0 - 2, $jd0 + 2);
    $core = tb_pc_day_core($ymd, $city, $nms);
    $sr = $core['sr']; $ss = $core['ss']; $sr2 = $core['sr2'];
    $n  = tb_pc_names();

    $fmt = function ($jd) use ($tz, $ymd) { return tb_pc_time($jd, $tz, $ymd); };
    $list = function ($segs, $namer) use ($fmt, $sr2) {
        $out = array();
        foreach ($segs as $s) {
            $out[] = array('name' => $namer($s[0]), 'end' => $s[1] >= $sr2 ? $fmt($s[1]) . ' వరకు' : $fmt($s[1]) . ' వరకు', 'past' => $s[1] >= $sr2);
        }
        return $out;
    };
    $tithis = $list(tb_pc_segments('tb_pc_elong', 12, 30, 12.19, $sr, $sr2), function ($i) {
        return ($i < 15 ? 'శుక్ల ' : 'బహుళ ') . tb_pc_tithi_name($i);
    });
    $naks = $list(tb_pc_segments('tb_pc_sid_moon', 360 / 27, 27, 13.18, $sr, $sr2), function ($i) use ($n) {
        return $n['nakshatra'][$i];
    });
    $yogas = $list(tb_pc_segments('tb_pc_yoga_deg', 360 / 27, 27, 14.17, $sr, $sr2), function ($i) {
        return tb_pc_yoga_names()[$i];
    });
    $karanas = $list(tb_pc_segments('tb_pc_elong', 6, 60, 12.19, $sr, $sr2), 'tb_pc_karana_name');

    // day split in 8 parts: రాహుకాలం, యమగండం, గుళిక (1-based part per weekday, Sun..Sat)
    $part = ($ss - $sr) / 8;
    $w    = $core['w'];
    $rahu = array(8, 2, 7, 5, 6, 4, 3);
    $yama = array(5, 4, 3, 2, 1, 7, 6);
    $guli = array(7, 6, 5, 4, 3, 2, 1);
    $range = function ($a, $b) use ($fmt) { return $fmt($a) . ' – ' . $fmt($b); };
    // దుర్ముహూర్తం: day of 15 muhurtas (Tuesday adds the 7th night muhurta)
    $mu   = ($ss - $sr) / 15;
    $nmu  = ($sr2 - $ss) / 15;
    $dur_day = array(array(14), array(9, 12), array(4), array(8), array(6, 12), array(4, 9), array(1, 2));
    $dur = array();
    foreach ($dur_day[$w] as $k) {
        $dur[] = $range($sr + ($k - 1) * $mu, $sr + $k * $mu);
    }
    if ($w === 2) {
        $dur[] = $range($ss + 6 * $nmu, $ss + 7 * $nmu);
    }
    $abhijit = $w === 3 ? '' : $range($sr + 7 * $mu, $sr + 8 * $mu); // not on Wednesdays

    $ti  = $core['t_sr'];
    // the year turns at Ugadi, the first day of nija Chaitra; Jan–Jun days in Margasira…Phalguna (or an adhika Chaitra) still belong to the old year
    $before_ugadi = $core['masa'] >= 6 || ($core['masa'] === 0 && $core['adhika']);
    $lunar_year = ($m <= 6 && $before_ugadi) ? $y - 1 : $y;
    $last_month = ($core['masa'] === 11 && !$core['adhika']) || ($core['masa'] === 0 && $core['adhika']);
    if ($last_month && $ti === 29 && $core['t_sr2'] >= 1 && $core['t_sr2'] < 15) {
        $lunar_year = $y; // padyami begins and ends inside this day: it is Ugadi, the new year has begun
    }
    $ruthu = array('వసంత', 'గ్రీష్మ', 'వర్ష', 'శరత్', 'హేమంత', 'శిశిర');
    $sun = $core['sun_sr'];

    $out = array(
        'ymd'        => $ymd,
        'city'       => $city,
        'samvatsara' => $n['samvatsara'][(($lunar_year - 1987) % 60 + 60) % 60],
        'ayanam'     => ($sun >= 270 || $sun < 90) ? 'ఉత్తరాయణం' : 'దక్షిణాయనం',
        'ruthu'      => $ruthu[intdiv($core['masa'], 2)] . ' ఋతువు',
        'masa'       => ($core['adhika'] ? 'అధిక ' : '') . $n['masa'][$core['masa']] . ' మాసం',
        'paksha'     => $ti < 15 ? 'శుక్ల పక్షం' : 'బహుళ పక్షం',
        'vaara'      => $n['vaara'][$w],
        'sunrise'    => $fmt($sr),
        'sunset'     => $fmt($ss),
        'tithi'      => $tithis,
        'nakshatra'  => $naks,
        'yoga'       => $yogas,
        'karana'     => $karanas,
        'rahu'       => $range($sr + ($rahu[$w] - 1) * $part, $sr + $rahu[$w] * $part),
        'yama'       => $range($sr + ($yama[$w] - 1) * $part, $sr + $yama[$w] * $part),
        'gulika'     => $range($sr + ($guli[$w] - 1) * $part, $sr + $guli[$w] * $part),
        'durmuhurtam'=> $dur,
        'abhijit'    => $abhijit,
    );
    set_transient($key, $out, 30 * DAY_IN_SECONDS);
    return $out;
}

/* ------------------------------------------------------------ a month */

/**
 * Festivals by lunar date: [name, masa, tithi index, rule]. Rules: arun (pre-dawn), udaya (sunrise),
 * mid (midday), apar (afternoon), prad (evening), nish (midnight); aparw / pradw = the tithi
 * touches that part of the day, not just its middle; midc = of two days, the one whose
 * madhyahnam the tithi covers more of (the first if equal). If the tithi misses the rule's moment on every day,
 * the day it holds at sunrise is used; if it misses sunrise too, the day it runs in. Optional 5th item:
 * bhadra_apar (రాఖీ) / bhadra_nish (కాముని పున్నమి): if భద్ర covers the moment and the పౌర్ణమి lasts long
 * enough the next morning, the next day; shravana (విజయదశమి): the next day when దశమి lasts 3 muhurtas
 * into it with శ్రవణం in its afternoon. Checked against published dates 2016–2036.
 */
function tb_pc_festival_rules() {
    return array(
        array('ఉగాది', 0, 0, 'udaya'),
        array('శ్రీరామ నవమి', 0, 8, 'midc'),
        array('అక్షయ తృతీయ', 1, 2, 'udaya'),
        array('తొలి ఏకాదశి', 3, 10, 'udaya'),
        array('గురు పౌర్ణమి', 3, 14, 'udaya'),
        array('నాగ పంచమి', 4, 4, 'udaya'),
        array('శ్రావణ పౌర్ణమి · రాఖీ', 4, 14, 'aparw', 'bhadra_apar'),
        array('శ్రీకృష్ణ జన్మాష్టమి', 4, 22, 'udaya'),
        array('వినాయక చవితి', 5, 3, 'midc'),
        array('విజయదశమి', 6, 9, 'apar', 'shravana'),
        array('నరక చతుర్దశి', 6, 28, 'arun'),
        array('దీపావళి', 6, 29, 'pradw'),
        array('నాగుల చవితి', 7, 3, 'udaya'),
        array('కార్తీక పౌర్ణమి', 7, 14, 'udaya'),
        array('వసంత పంచమి', 10, 4, 'mid'),
        array('రథ సప్తమి', 10, 6, 'udaya'),
        array('మహా శివరాత్రి', 10, 28, 'nish'),
        array('కాముని పున్నమి', 11, 14, 'pradw', 'bhadra_nish'), // హోళీ follows the next day
    );
}

/** Month grid data: one entry per civil day, with tithi at sunrise and festivals. Cached. */
function tb_pc_month($y, $m, $city) {
    $key = 'tb_pcm_' . md5($y . '-' . $m . $city) . '_v5';
    if (($c = get_transient($key)) !== false) {
        return $c;
    }
    $days_in = (int) gmdate('t', gmmktime(12, 0, 0, $m, 1, $y));
    $first   = tb_pc_jdn($y, $m, 1);
    $nms     = tb_pc_new_moons($first - 20, $first + $days_in + 20);

    // days of the month plus a margin either side (festival rules look at neighbours)
    $core = array();
    for ($k = -16; $k < $days_in + 16; $k++) {
        $ymd = gmdate('Y-m-d', gmmktime(12, 0, 0, $m, 1 + $k, $y));
        $core[$ymd] = tb_pc_day_core($ymd, $city, $nms);
    }
    $keys = array_keys($core);
    $fest = array();
    $add  = function ($ymd, $name) use (&$fest) { $fest[$ymd][] = $name; };

    // lunar-date festivals; a tithi that never touches the rule's moment (kshaya) falls on the day it runs in
    foreach (tb_pc_festival_rules() as $r) {
        list($name, $masa, $tithi, $rule) = $r;
        $shift = isset($r[4]) ? $r[4] : '';
        $field = array('arun' => 't_arun', 'udaya' => 't_sr', 'mid' => 't_mid', 'apar' => 't_apar', 'prad' => 't_prad', 'nish' => 't_nish',
                       'midc' => 't_sr', 'aparw' => 'w_apar', 'pradw' => 'w_prad')[$rule];
        $has = function ($v) use ($tithi) {
            if (!is_array($v)) {
                return $v === $tithi;
            }
            list($a, $b) = $v; // the tithi at both ends of a window: in it if either end, or passed through
            return $a === $tithi || $b === $tithi || (($tithi - $a + 30) % 30 > 0 && ($tithi - $a + 30) % 30 < ($b - $a + 30) % 30);
        };
        $hit = array();
        if ($rule === 'midc') {
            $cov = function ($c) use ($tithi) { return count(array_keys($c['s_mid'], $tithi, true)); };
            foreach ($keys as $i => $ymd) {
                $c = $core[$ymd];
                if ($c['adhika'] || $c['masa'] !== $masa || !$cov($c)) {
                    continue;
                }
                $cn = isset($keys[$i + 1]) ? $core[$keys[$i + 1]] : null;
                $hit[($cn && !$cn['adhika'] && $cn['masa'] === $masa && $cov($cn) > $cov($c)) ? $keys[$i + 1] : $ymd] = true;
                break;
            }
        }
        foreach (array_unique(array($field, 't_sr')) as $fld) {
            if ($hit) {
                break;
            }
            foreach ($keys as $i => $ymd) {
                $c = $core[$ymd];
                if ($c['adhika'] || $c['masa'] !== $masa) {
                    continue;
                }
                if ($has($c[$fld]) && !($i > 0 && isset($hit[$keys[$i - 1]]))) {
                    $hit[$ymd] = true;
                }
            }
            if ($hit) {
                break;
            }
        }
        if ($hit && $shift) {
            $moved = array();
            $bh    = function ($e) { return $e >= 168 && $e < 174; }; // భద్ర: first half of పౌర్ణమి
            foreach (array_keys($hit) as $ymd) {
                $i  = array_search($ymd, $keys, true);
                $c  = $core[$ymd];
                $cn = isset($keys[$i + 1]) ? $core[$keys[$i + 1]] : null;
                $go = $cn && (
                    ($shift === 'bhadra_apar' && ($bh($c['e_apar'][0]) || $bh($c['e_apar'][1])) && $cn['t_3mu'] === $tithi) ||
                    ($shift === 'bhadra_nish' && $bh($c['e_nish']) && $cn['t_3pr'] === $tithi) ||
                    ($shift === 'shravana' && $c['t_sr'] !== $tithi && $cn['t_3mu'] === $tithi && $cn['nk_apar'] === 21)
                );
                $moved[$go ? $keys[$i + 1] : $ymd] = true;
            }
            $hit = $moved;
        }
        if (!$hit) {
            // the tithi began and ended between two sunrises: the festival is on that day.
            // Its month may only start during the day (e.g. Ugadi right after a morning new moon).
            foreach ($keys as $i => $ymd) {
                $c  = $core[$ymd];
                $cn = isset($keys[$i + 1]) ? $core[$keys[$i + 1]] : $c;
                $in_month = (!$c['adhika'] && $c['masa'] === $masa) || (!$cn['adhika'] && $cn['masa'] === $masa);
                if ($in_month && $c['t_sr'] === ($tithi + 29) % 30 && $c['t_sr2'] === ($tithi + 1) % 30) {
                    $hit[$ymd] = true;
                }
            }
        }
        foreach (array_keys($hit) as $ymd) {
            $add($ymd, $name);
            if ($name === 'కాముని పున్నమి') {
                $add(gmdate('Y-m-d', strtotime($ymd . ' 12:00 UTC') + DAY_IN_SECONDS), 'హోళీ');
            }
        }
    }

    foreach ($keys as $i => $ymd) {
        $c = $core[$ymd];
        // మకర సంక్రాంతి: the Sun enters Makara this day (after sunset → next day); భోగి before, కనుమ after
        if ($c['sun_sr'] < 270 && $c['sun_sr2'] >= 270) {
            $tc  = tb_pc_reach('tb_pc_sid_sun', 270, $c['sr'], 0.9856);
            $day = $tc <= $c['ss'] ? $i : $i + 1;
            if (isset($keys[$day - 1], $keys[$day + 1])) {
                $add($keys[$day - 1], 'భోగి');
                $add($keys[$day], 'మకర సంక్రాంతి');
                $add($keys[$day + 1], 'కనుమ');
            }
        }
        // ఏకాదశి: at sunrise, or (if it never is) the day it begins and ends in;
        // ముక్కోటి (వైకుంఠ) ఏకాదశి is the shukla one while the Sun is in Dhanus
        foreach (array(10, 25) as $ek) {
            if ($c['t_sr'] === $ek || ($c['t_sr'] === $ek - 1 && $c['t_sr2'] === $ek + 1)) {
                $add($ymd, ($ek === 10 && $c['sun_sr'] >= 240 && $c['sun_sr'] < 270) ? 'ముక్కోటి ఏకాదశి' : 'ఏకాదశి');
            }
        }
        // వరలక్ష్మీ వ్రతం: the Friday before Shravana Purnima
        if ($c['w'] === 5 && !$c['adhika'] && $c['masa'] === 4 && $c['t_sr'] < 14) {
            $is_last = true;
            for ($j = $i + 1; $j <= $i + 7 && isset($keys[$j]); $j++) {
                $cj = $core[$keys[$j]];
                if ($cj['t_sr'] >= 14 || $cj['masa'] !== 4) {
                    break;
                }
                if ($cj['w'] === 5) {
                    $is_last = false;
                }
            }
            if ($is_last) {
                $add($ymd, 'వరలక్ష్మీ వ్రతం');
            }
        }
    }

    $n   = tb_pc_names();
    $out = array();
    foreach ($keys as $ymd) {
        if ((int) substr($ymd, 5, 2) !== $m) {
            continue;
        }
        $c = $core[$ymd];
        $t = $c['t_sr'];
        $f = isset($fest[$ymd]) ? $fest[$ymd] : array();
        if (count($f) > 1) {
            $f = array_values(array_diff($f, array('ఏకాదశి'))); // a named festival says more than "ఏకాదశి"
        }
        $out[$ymd] = array(
            'pk'    => ($t === 14 || $t === 29) ? '' : ($t < 15 ? 'శు.' : 'బ.'),
            'tithi' => tb_pc_tithi_name($t),
            'moon'  => $t === 14 ? 'full' : ($t === 29 ? 'new' : ''),
            'masa'  => ($c['adhika'] ? 'అధిక ' : '') . $n['masa'][$c['masa']],
            'fest'  => $f,
            'w'     => $c['w'],
        );
    }
    set_transient($key, $out, 30 * DAY_IN_SECONDS);
    return $out;
}

/* ------------------------------------------------------------ page */

/** Ask LiteSpeed Cache to keep this page only until midnight in $tz (the "today" view changes then). */
function tb_pc_cache_until_midnight($tz) {
    $now  = new DateTime('now', new DateTimeZone($tz));
    $next = new DateTime('tomorrow 00:00:30', new DateTimeZone($tz));
    do_action('litespeed_control_set_ttl', max(60, $next->getTimestamp() - $now->getTimestamp()));
}

function tb_pc_valid_date($s) {
    if (!is_string($s) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) {
        return '';
    }
    return (checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && $m[1] >= 1900 && $m[1] <= 2100) ? $s : '';
}

function tb_pc_url($args) {
    $page = get_page_by_path('panchangam');
    $base = $page ? get_permalink($page) : home_url('/panchangam/');
    return add_query_arg($args, $base);
}

add_shortcode('telugubidda_panchangam', 'tb_pc_render');
function tb_pc_render() {
    $city  = tb_pc_city_key();
    $place = tb_pc_cities()[$city];
    $tz    = $place[3];
    $today = (new DateTime('now', new DateTimeZone($tz)))->format('Y-m-d');
    $ymd   = tb_pc_valid_date(isset($_GET['d']) ? wp_unslash($_GET['d']) : '');
    if ($ymd === '') {
        $ymd = $today;
        tb_pc_cache_until_midnight($tz);
    }
    list($y, $m, $d) = array_map('intval', explode('-', $ymd));
    $p     = tb_pc_day($ymd, $city);
    $month = tb_pc_month($y, $m, $city);
    $fest  = isset($month[$ymd]) ? $month[$ymd]['fest'] : array();
    $mnames = array(1 => 'జనవరి', 'ఫిబ్రవరి', 'మార్చి', 'ఏప్రిల్', 'మే', 'జూన్', 'జూలై', 'ఆగస్టు', 'సెప్టెంబరు', 'అక్టోబరు', 'నవంబరు', 'డిసెంబరు');
    $civil = $p['vaara'] . ', ' . $d . ' ' . $mnames[$m] . ' ' . $y;
    $shift = function ($days) use ($y, $m, $d) { return gmdate('Y-m-d', gmmktime(12, 0, 0, $m, $d + $days, $y)); };
    $cargs = $city === 'hyderabad' ? array() : array('city' => $city);
    $prev_m = gmdate('Y-m-01', gmmktime(12, 0, 0, $m - 1, 1, $y));
    $next_m = gmdate('Y-m-01', gmmktime(12, 0, 0, $m + 1, 1, $y));

    $row = function ($label, $items) {
        echo '<div class="tb-pc-row"><dt>' . esc_html($label) . '</dt><dd>';
        foreach ($items as $it) {
            echo '<span class="tb-pc-seg"><b>' . esc_html($it['name']) . '</b> <small>' . esc_html($it['end']) . '</small></span>';
        }
        echo '</dd></div>';
    };

    ob_start();
    ?>
    <div class="tb-pc">
      <header class="tb-pc-head">
        <div>
          <span class="tb-label">తెలుగు పంచాంగం</span>
          <h1 class="tb-arch-title"><?php echo esc_html($civil); ?></h1>
          <p class="tb-pc-year"><?php echo esc_html($p['samvatsara'] . ' నామ సంవత్సరం · ' . $p['ayanam'] . ' · ' . $p['ruthu'] . ' · ' . $p['masa'] . ' · ' . $p['paksha']); ?></p>
          <?php if ($fest) : ?><p class="tb-pc-fest"><?php echo esc_html(implode(' · ', $fest)); ?></p><?php endif; ?>
        </div>
        <form class="tb-pc-tools" method="get" action="<?php echo esc_url(tb_pc_url(array())); ?>">
          <label class="tb-sr-only" for="tb-pc-city">ఊరు</label>
          <select id="tb-pc-city" name="city" onchange="this.form.submit()">
            <?php foreach (tb_pc_cities() as $k => $c) : ?>
              <option value="<?php echo esc_attr($k); ?>"<?php selected($k, $city); ?>><?php echo esc_html($c[0]); ?></option>
            <?php endforeach; ?>
          </select>
          <label class="tb-sr-only" for="tb-pc-date">తేదీ</label>
          <input id="tb-pc-date" type="date" name="d" value="<?php echo esc_attr($ymd); ?>" min="1900-01-01" max="2100-12-31" onchange="this.form.submit()">
          <noscript><button type="submit">చూపించు</button></noscript>
        </form>
      </header>

      <nav class="tb-pc-nav" aria-label="రోజులు">
        <a class="tb-chip" href="<?php echo esc_url(tb_pc_url($cargs + array('d' => $shift(-1)))); ?>">← ముందు రోజు</a>
        <?php if ($ymd !== $today) : ?><a class="tb-chip" href="<?php echo esc_url(tb_pc_url($cargs)); ?>">ఈ రోజు</a><?php endif; ?>
        <a class="tb-chip" href="<?php echo esc_url(tb_pc_url($cargs + array('d' => $shift(1)))); ?>">తర్వాత రోజు →</a>
      </nav>

      <div class="tb-pc-grid">
        <section class="tb-pc-card">
          <h2 class="tb-pc-h">పంచాంగం</h2>
          <dl>
            <?php $row('తిథి', $p['tithi']); ?>
            <?php $row('నక్షత్రం', $p['nakshatra']); ?>
            <?php $row('యోగం', $p['yoga']); ?>
            <?php $row('కరణం', $p['karana']); ?>
            <div class="tb-pc-row"><dt>వారం</dt><dd><b><?php echo esc_html($p['vaara']); ?></b></dd></div>
          </dl>
        </section>
        <section class="tb-pc-card">
          <h2 class="tb-pc-h">సూర్యుడు</h2>
          <dl>
            <div class="tb-pc-row"><dt>సూర్యోదయం</dt><dd><b><?php echo esc_html($p['sunrise']); ?></b></dd></div>
            <div class="tb-pc-row"><dt>సూర్యాస్తమయం</dt><dd><b><?php echo esc_html($p['sunset']); ?></b></dd></div>
          </dl>
          <h2 class="tb-pc-h tb-pc-h-bad">వర్జ్య సమయాలు</h2>
          <dl>
            <div class="tb-pc-row"><dt>రాహుకాలం</dt><dd><?php echo esc_html($p['rahu']); ?></dd></div>
            <div class="tb-pc-row"><dt>యమగండం</dt><dd><?php echo esc_html($p['yama']); ?></dd></div>
            <div class="tb-pc-row"><dt>గుళిక కాలం</dt><dd><?php echo esc_html($p['gulika']); ?></dd></div>
            <div class="tb-pc-row"><dt>దుర్ముహూర్తం</dt><dd><?php echo esc_html(implode(', ', $p['durmuhurtam'])); ?></dd></div>
          </dl>
          <?php if ($p['abhijit']) : ?>
            <h2 class="tb-pc-h tb-pc-h-good">శుభ సమయం</h2>
            <dl><div class="tb-pc-row"><dt>అభిజిత్ ముహూర్తం</dt><dd><?php echo esc_html($p['abhijit']); ?></dd></div></dl>
          <?php endif; ?>
        </section>
      </div>

      <section class="tb-pc-month">
        <div class="tb-head">
          <h2 class="tb-h"><?php echo esc_html($mnames[$m] . ' ' . $y); ?></h2>
          <span class="tb-pc-mnav">
            <a href="<?php echo esc_url(tb_pc_url($cargs + array('d' => $prev_m))); ?>" aria-label="ముందు నెల">←</a>
            <a href="<?php echo esc_url(tb_pc_url($cargs + array('d' => $next_m))); ?>" aria-label="తర్వాత నెల">→</a>
          </span>
        </div>
        <div class="tb-pc-cal" role="grid">
          <?php foreach (array('ఆది', 'సోమ', 'మంగళ', 'బుధ', 'గురు', 'శుక్ర', 'శని') as $wd) : ?>
            <div class="tb-pc-wd" role="columnheader"><?php echo esc_html($wd); ?></div>
          <?php endforeach;
          $lead = (int) gmdate('w', gmmktime(12, 0, 0, $m, 1, $y));
          for ($i = 0; $i < $lead; $i++) {
              echo '<div class="tb-pc-cell is-empty"></div>';
          }
          foreach ($month as $day => $info) :
              $cls = 'tb-pc-cell' . ($day === $ymd ? ' is-sel' : '') . ($day === $today ? ' is-today' : '') . ($info['fest'] ? ' has-fest' : '') . ($info['w'] === 0 ? ' is-sun' : ''); ?>
            <a class="<?php echo esc_attr($cls); ?>" href="<?php echo esc_url(tb_pc_url($cargs + array('d' => $day))); ?>">
              <span class="tb-pc-num"><?php echo (int) substr($day, 8, 2); ?><?php if ($info['moon']) : ?><i class="tb-pc-moon is-<?php echo esc_attr($info['moon']); ?>" aria-hidden="true"></i><?php endif; ?></span>
              <span class="tb-pc-ti"><?php if ($info['pk']) : ?><span class="tb-pc-pk"><?php echo esc_html($info['pk']); ?> </span><?php endif; ?><?php echo esc_html($info['tithi']); ?></span>
              <?php if ($info['fest']) : ?><span class="tb-pc-f"><?php echo esc_html(implode(', ', $info['fest'])); ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      </section>

      <p class="tb-pc-note">
        <?php echo esc_html($place[0]); ?> సూర్యోదయం ఆధారంగా, అక్కడి స్థానిక సమయంలో. తిథి, నక్షత్రం సూర్యోదయ సమయానికి ఉన్నవి; సమయాలు ఆధునిక ఖగోళ గణనతో (దృక్ పద్ధతి, లాహిరి అయనాంశ).
        సూర్యోదయానికి దగ్గరగా తిథి మారే కొన్ని రోజుల్లో కొన్ని పంచాంగాలతో తేడా ఉండవచ్చు.
      </p>
    </div>
    <?php
    return ob_get_clean();
}

/* ------------------------------------------------------------ setup */

// Make the page once (and keep it): /panchangam/ with the shortcode.
add_action('admin_init', function () {
    if (get_option('tb_pc_page_done')) {
        return;
    }
    if (!get_page_by_path('panchangam')) {
        wp_insert_post(array(
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'తెలుగు పంచాంగం',
            'post_name'    => 'panchangam',
            'post_content' => '<!-- wp:shortcode -->[telugubidda_panchangam]<!-- /wp:shortcode -->',
        ));
    }
    update_option('tb_pc_page_done', 1);
});

// Add "పంచాంగం" to the site menu once (move or remove it under Appearance → Menus).
add_action('admin_init', function () {
    if (get_option('tb_pc_menu_done')) {
        return;
    }
    $menu = wp_get_nav_menu_object('Telugu Bidda Menu');
    $page = get_page_by_path('panchangam');
    if ($menu && $page) {
        wp_update_nav_menu_item($menu->term_id, 0, array(
            'menu-item-title'     => 'పంచాంగం',
            'menu-item-object'    => 'page',
            'menu-item-object-id' => $page->ID,
            'menu-item-type'      => 'post_type',
            'menu-item-status'    => 'publish',
            'menu-item-position'  => 2,
        ));
    }
    update_option('tb_pc_menu_done', 1);
});

function tb_pc_css() {
    return '
/* ===== panchangam page ===== */
.tb-pc-head{background:var(--cream);border-radius:20px;padding:26px 28px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:18px 28px}
.tb-pc-year{margin:8px 0 0;font-size:16px;color:var(--ink2);line-height:1.7}
.tb-pc-fest{display:inline-block;margin:10px 0 0;background:var(--red);color:#fff;font-weight:600;font-size:15px;border-radius:999px;padding:6px 16px}
.tb-pc-tools{display:flex;flex-wrap:wrap;gap:10px}
.tb-pc-tools select,.tb-pc-tools input{font:inherit;font-size:15px;color:var(--ink);background:#fff;border:1px solid #ddd5ca;border-radius:999px;padding:10px 16px;min-height:44px}
.tb-pc-tools select:focus,.tb-pc-tools input:focus{outline:none;border-color:var(--red);box-shadow:0 0 0 3px rgba(158,27,27,.12)}
.tb-pc-nav{display:flex;flex-wrap:wrap;gap:8px;margin:16px 0 0}
.tb-pc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(420px,100%),1fr));gap:16px;margin-top:16px}
.tb-pc-card{border:1px solid var(--line);border-radius:16px;padding:20px 22px;background:#fff}
.tb-pc-card dl{margin:0}
.tb-home h2.tb-pc-h{font-size:14px;font-weight:700;color:var(--gold);letter-spacing:.3px;margin:0 0 6px;font-family:inherit}
.tb-home h2.tb-pc-h-bad{color:var(--red);margin-top:18px}
.tb-home h2.tb-pc-h-good{color:#3d7a3d;margin-top:18px}
.tb-pc-row{display:flex;gap:14px;padding:9px 0;border-bottom:1px solid var(--line2)}
.tb-pc-row:last-child{border-bottom:none}
.tb-pc-row dt{flex:0 0 120px;color:var(--muted);font-size:15px}
.tb-pc-row dd{margin:0;flex:1;min-width:0;font-size:15.5px;display:flex;flex-direction:column;gap:3px}
.tb-pc-row dd b{color:var(--ink);font-weight:700}
.tb-pc-seg small{color:var(--muted);font-size:13.5px}
.tb-pc-month{margin-top:36px}
.tb-pc-mnav{display:flex;gap:6px}
.tb-home .tb-pc-mnav a{display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border:1px solid var(--line);border-radius:999px;color:#3d3631;font-weight:700}
.tb-home .tb-pc-mnav a:hover{border-color:var(--red);color:var(--red)}
.tb-pc-cal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px}
.tb-pc-wd{text-align:center;font-size:13px;font-weight:600;color:var(--muted);padding:4px 0}
.tb-home .tb-pc-cell{display:flex;flex-direction:column;gap:2px;min-height:92px;border:1px solid var(--line);border-radius:12px;padding:8px 9px;color:var(--ink);background:#fff;min-width:0}
.tb-home .tb-pc-cell:hover{border-color:#c9b9a3;color:var(--ink)}
.tb-pc-cell.is-empty{border:none;background:none;min-height:0}
.tb-pc-cell.is-sun .tb-pc-num{color:var(--red)}
.tb-home .tb-pc-cell.has-fest{background:#fbf4e6;border-color:#efdcb4}
.tb-home .tb-pc-cell.is-today{box-shadow:inset 0 0 0 2px var(--gold)}
.tb-home .tb-pc-cell.is-sel{background:var(--ink);border-color:var(--ink);color:#fff}
.tb-home .tb-pc-cell.is-sel .tb-pc-num,.tb-home .tb-pc-cell.is-sel .tb-pc-ti,.tb-home .tb-pc-cell.is-sel .tb-pc-f{color:#fff}
.tb-pc-num{display:flex;align-items:center;justify-content:space-between;font-weight:700;font-size:16px}
.tb-pc-moon{display:inline-block;width:11px;height:11px;border-radius:50%;border:1.5px solid var(--gold)}
.tb-pc-moon.is-full{background:#f2c21a;border-color:#f2c21a}
.tb-pc-moon.is-new{background:var(--ink);border-color:var(--ink)}
.tb-pc-cell.is-sel .tb-pc-moon.is-new{border-color:#fff}
.tb-pc-ti{font-size:12.5px;color:var(--ink2);line-height:1.4;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.tb-pc-f{font-size:12px;font-weight:600;color:var(--red);line-height:1.35}
.tb-pc-note{margin:24px 0 0;font-size:13.5px;color:var(--muted);line-height:1.7}
@media(max-width:640px){
  .tb-pc-head{padding:20px 18px}
  .tb-pc-tools,.tb-pc-tools select,.tb-pc-tools input{width:100%}
  .tb-pc-row dt{flex-basis:96px;font-size:14px}
  .tb-pc-cal{gap:3px}
  .tb-home .tb-pc-cell{min-height:64px;padding:5px 3px;border-radius:8px}
  .tb-pc-num{font-size:14px}
  .tb-pc-ti{font-size:10px;letter-spacing:-.2px;white-space:normal;overflow:visible;text-overflow:clip;overflow-wrap:anywhere}
  .tb-pc-pk{display:none}
  .tb-pc-f{font-size:10px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
}
';
}
