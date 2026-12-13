<?php
/**
 * Telugu calendar (పంచాంగం) for a day: samvatsaram, masam (amanta, with adhika
 * masam), paksham, tithi, nakshatram, vaaram.
 *
 * Computed here, no outside service: sun and moon positions from Jean Meeus,
 * "Astronomical Algorithms" (sun: ch. 25, ~0.01°; moon: ch. 47 main terms, ~10″),
 * Lahiri ayanamsa for the sidereal parts. As in Telugu almanacs, tithi and
 * nakshatram are the ones running at sunrise, here at Hyderabad.
 *
 * Almanacs that use the older Surya Siddhanta formulas can differ from this
 * (and from Drik-style almanacs) on a few days a year when a tithi changes
 * within minutes of sunrise.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ------------------------------------------------------------ astronomy */

function tb_pc_norm($deg) {
    $deg = fmod($deg, 360.0);
    return $deg < 0 ? $deg + 360.0 : $deg;
}

/** Julian Day (UT) → Julian centuries of TT from J2000 (ΔT ≈ 69 s). */
function tb_pc_T($jd) {
    return ($jd + 69.0 / 86400.0 - 2451545.0) / 36525.0;
}

/** Apparent geocentric ecliptic longitude of the Sun, degrees (tropical). */
function tb_pc_sun($jd) {
    $T  = tb_pc_T($jd);
    $L0 = 280.46646 + 36000.76983 * $T + 0.0003032 * $T * $T;
    $M  = deg2rad(357.52911 + 35999.05029 * $T - 0.0001537 * $T * $T);
    $C  = (1.914602 - 0.004817 * $T - 0.000014 * $T * $T) * sin($M)
        + (0.019993 - 0.000101 * $T) * sin(2 * $M)
        + 0.000289 * sin(3 * $M);
    $om = deg2rad(125.04 - 1934.136 * $T);
    return tb_pc_norm($L0 + $C - 0.00569 - 0.00478 * sin($om));
}

/** Apparent geocentric ecliptic longitude of the Moon, degrees (tropical). */
function tb_pc_moon($jd) {
    static $terms = array( // D, M, M', F, Σl (1e-6 degree)
        array(0,0,1,0,6288774), array(2,0,-1,0,1274027), array(2,0,0,0,658314), array(0,0,2,0,213618),
        array(0,1,0,0,-185116), array(0,0,0,2,-114332), array(2,0,-2,0,58793), array(2,-1,-1,0,57066),
        array(2,0,1,0,53322), array(2,-1,0,0,45758), array(0,1,-1,0,-40923), array(1,0,0,0,-34720),
        array(0,1,1,0,-30383), array(2,0,0,-2,15327), array(0,0,1,2,-12528), array(0,0,1,-2,10980),
        array(4,0,-1,0,10675), array(0,0,3,0,10034), array(4,0,-2,0,8548), array(2,1,-1,0,-7888),
        array(2,1,0,0,-6766), array(1,0,-1,0,-5163), array(1,1,0,0,4987), array(2,-1,1,0,4036),
        array(2,0,2,0,3994), array(4,0,0,0,3861), array(2,0,-3,0,3665), array(0,1,-2,0,-2689),
        array(2,0,-1,2,-2602), array(2,-1,-2,0,2390), array(1,0,1,0,-2348), array(2,-2,0,0,2236),
        array(0,1,2,0,-2120), array(0,2,0,0,-2069), array(2,-2,-1,0,2048), array(2,0,1,-2,-1773),
        array(2,0,0,2,-1595), array(4,-1,-1,0,1215), array(0,0,2,2,-1110), array(3,0,-1,0,-892),
        array(2,1,1,0,-810), array(4,-1,-2,0,759), array(0,2,-1,0,-713), array(2,2,-1,0,-700),
        array(2,1,-2,0,691), array(2,-1,0,-2,596), array(4,0,1,0,549), array(0,0,4,0,537),
        array(4,-1,0,0,520), array(1,0,-2,0,-487), array(2,1,0,-2,-399), array(0,0,2,-2,-381),
        array(1,1,1,0,351), array(3,0,-2,0,-340), array(4,0,-3,0,330), array(2,-1,2,0,327),
        array(0,2,1,0,-323), array(1,1,-1,0,299), array(2,0,3,0,294),
    );
    $T  = tb_pc_T($jd);
    $T2 = $T * $T; $T3 = $T2 * $T; $T4 = $T3 * $T;
    $Lp = 218.3164477 + 481267.88123421 * $T - 0.0015786 * $T2 + $T3 / 538841 - $T4 / 65194000;
    $D  = deg2rad(297.8501921 + 445267.1114034 * $T - 0.0018819 * $T2 + $T3 / 545868 - $T4 / 113065000);
    $M  = deg2rad(357.5291092 + 35999.0502909 * $T - 0.0001536 * $T2 + $T3 / 24490000);
    $Mp = deg2rad(134.9633964 + 477198.8675055 * $T + 0.0087414 * $T2 + $T3 / 69699 - $T4 / 14712000);
    $F  = deg2rad(93.2720950 + 483202.0175233 * $T - 0.0036539 * $T2 - $T3 / 3526000 + $T4 / 863310000);
    $E  = 1 - 0.002516 * $T - 0.0000074 * $T2;
    $sum = 0.0;
    foreach ($terms as $t) {
        $c = $t[4];
        if (abs($t[1]) === 1) {
            $c *= $E;
        } elseif (abs($t[1]) === 2) {
            $c *= $E * $E;
        }
        $sum += $c * sin($t[0] * $D + $t[1] * $M + $t[2] * $Mp + $t[3] * $F);
    }
    $A1 = deg2rad(119.75 + 131.849 * $T);
    $A2 = deg2rad(53.09 + 479264.290 * $T);
    $LpR = deg2rad($Lp);
    $sum += 3958 * sin($A1) + 1962 * sin($LpR - $F) + 318 * sin($A2);
    $om = deg2rad(125.04 - 1934.136 * $T);
    return tb_pc_norm($Lp + $sum / 1000000 - 0.00478 * sin($om)); // + nutation, as for the Sun
}

/** Lahiri ayanamsa, degrees. */
function tb_pc_ayanamsa($jd) {
    return 23.85675 + 1.39689 * tb_pc_T($jd);
}

/** Moon minus Sun, 0–360 (12° per tithi). */
function tb_pc_elong($jd) {
    return tb_pc_norm(tb_pc_moon($jd) - tb_pc_sun($jd));
}

/** The new moon nearest before ($dir = -1) or after ($dir = +1) $jd. */
function tb_pc_new_moon($jd, $dir) {
    $e = tb_pc_elong($jd);
    $t = $dir < 0 ? $jd - $e / 12.19 : $jd + (360 - $e) / 12.19;
    for ($i = 0; $i < 30; $i++) {
        $d = tb_pc_elong($t);
        if ($d > 180) {
            $d -= 360;
        }
        $t -= $d / 12.19;
        if (abs($d) < 1e-6) {
            break;
        }
    }
    return $t;
}

/** Sunrise (or with $set, sunset) as JD (UT) on a civil date at the given place. */
function tb_pc_sunrise($y, $m, $d, $lat, $lon, $set = false) {
    $jd0 = tb_pc_jdn($y, $m, $d) - 0.5; // 0h UT
    $t   = $jd0 + ($set ? 0.75 : 0.25) - $lon / 360.0; // ~6 a.m. / 6 p.m. local mean time
    $phi = deg2rad($lat);
    for ($i = 0; $i < 4; $i++) {
        $T   = tb_pc_T($t);
        $lam = deg2rad(tb_pc_sun($t));
        $eps = deg2rad(23.439291 - 0.0130042 * $T);
        $ra  = rad2deg(atan2(cos($eps) * sin($lam), cos($lam)));
        $dec = asin(sin($eps) * sin($lam));
        $cosH = (sin(deg2rad(-0.833)) - sin($phi) * sin($dec)) / (cos($phi) * cos($dec));
        $H0  = rad2deg(acos(max(-1, min(1, $cosH))));
        $gmst = 280.46061837 + 360.98564736629 * ($t - 2451545.0);
        $h   = tb_pc_norm($gmst + $lon - $ra);
        if ($h > 180) {
            $h -= 360;
        }
        $dh  = ($set ? $H0 : -$H0) - $h;
        while ($dh > 180) { $dh -= 360; }
        while ($dh < -180) { $dh += 360; }
        $t  += $dh / 360.98564736629;
    }
    return $t;
}

/** Julian Day number at noon for a Gregorian date (no calendar extension needed). */
function tb_pc_jdn($y, $m, $d) {
    $a = intdiv(14 - $m, 12);
    $yy = $y + 4800 - $a;
    $mm = $m + 12 * $a - 3;
    return $d + intdiv(153 * $mm + 2, 5) + 365 * $yy + intdiv($yy, 4) - intdiv($yy, 100) + intdiv($yy, 400) - 32045;
}

/* ------------------------------------------------------------ names */

function tb_pc_names() {
    return array(
        'samvatsara' => array('ప్రభవ','విభవ','శుక్ల','ప్రమోదూత','ప్రజోత్పత్తి','ఆంగీరస','శ్రీముఖ','భావ','యువ','ధాత',
            'ఈశ్వర','బహుధాన్య','ప్రమాది','విక్రమ','వృష','చిత్రభాను','స్వభాను','తారణ','పార్థివ','వ్యయ',
            'సర్వజిత్','సర్వధారి','విరోధి','వికృతి','ఖర','నందన','విజయ','జయ','మన్మథ','దుర్ముఖి',
            'హేవిళంబి','విళంబి','వికారి','శార్వరి','ప్లవ','శుభకృత్','శోభకృత్','క్రోధి','విశ్వావసు','పరాభవ',
            'ప్లవంగ','కీలక','సౌమ్య','సాధారణ','విరోధికృత్','పరీధావి','ప్రమాదీచ','ఆనంద','రాక్షస','నల',
            'పింగళ','కాళయుక్తి','సిద్ధార్థి','రౌద్రి','దుర్మతి','దుందుభి','రుధిరోద్గారి','రక్తాక్షి','క్రోధన','అక్షయ'),
        'masa'  => array('చైత్ర','వైశాఖ','జ్యేష్ఠ','ఆషాఢ','శ్రావణ','భాద్రపద','ఆశ్వయుజ','కార్తీక','మార్గశిర','పుష్య','మాఘ','ఫాల్గుణ'),
        'tithi' => array('పాడ్యమి','విదియ','తదియ','చవితి','పంచమి','షష్ఠి','సప్తమి','అష్టమి','నవమి','దశమి',
            'ఏకాదశి','ద్వాదశి','త్రయోదశి','చతుర్దశి'),
        'nakshatra' => array('అశ్విని','భరణి','కృత్తిక','రోహిణి','మృగశిర','ఆర్ద్ర','పునర్వసు','పుష్యమి','ఆశ్లేష',
            'మఖ','పుబ్బ','ఉత్తర','హస్త','చిత్త','స్వాతి','విశాఖ','అనూరాధ','జ్యేష్ఠ','మూల',
            'పూర్వాషాఢ','ఉత్తరాషాఢ','శ్రవణం','ధనిష్ఠ','శతభిషం','పూర్వాభాద్ర','ఉత్తరాభాద్ర','రేవతి'),
        'vaara' => array('ఆదివారం','సోమవారం','మంగళవారం','బుధవారం','గురువారం','శుక్రవారం','శనివారం'),
    );
}

/* ------------------------------------------------------------ the day */

/**
 * Panchangam for a civil date (default: today in the site's time zone), at sunrise in Hyderabad.
 * Returns array with indexes and Telugu names; cached per date.
 */
function tb_panchang($ymd = null) {
    if ($ymd === null) {
        $ymd = function_exists('current_time') ? current_time('Y-m-d') : gmdate('Y-m-d');
    }
    $key = 'tb_pc_' . str_replace('-', '', $ymd) . '_v3';
    if (function_exists('get_transient') && ($c = get_transient($key)) !== false) {
        return $c;
    }
    list($y, $m, $d) = array_map('intval', explode('-', $ymd));
    $lat = 17.385; $lon = 78.4867; // Hyderabad

    $sr    = tb_pc_sunrise($y, $m, $d, $lat, $lon);
    $elong = tb_pc_elong($sr);
    $ti    = (int) floor($elong / 12);                 // 0..29
    $sid_moon = tb_pc_norm(tb_pc_moon($sr) - tb_pc_ayanamsa($sr));
    $nk    = (int) floor($sid_moon / (360 / 27));      // 0..26

    // amanta month: named from the Sun's sidereal sign at the new moon that began it;
    // if the Sun is in the same sign at both ends, it is an adhika (extra) month
    $nm0 = tb_pc_new_moon($sr, -1);
    $nm1 = tb_pc_new_moon($sr, +1);
    $r0  = (int) floor(tb_pc_norm(tb_pc_sun($nm0) - tb_pc_ayanamsa($nm0)) / 30);
    $r1  = (int) floor(tb_pc_norm(tb_pc_sun($nm1) - tb_pc_ayanamsa($nm1)) / 30);
    $masa   = ($r0 + 1) % 12;                         // Sun in మీనం (11) → చైత్రం (0)
    $adhika = ($r0 === $r1);

    // the year turns at Ugadi, the first day of nija Chaitra; Jan–Jun days in Margasira…Phalguna (or an adhika Chaitra) still belong to the old year
    $before_ugadi = $masa >= 6 || ($masa === 0 && $adhika);
    $lunar_year = ($m <= 6 && $before_ugadi) ? $y - 1 : $y;
    if ($ti === 29 && (($masa === 11 && !$adhika) || ($masa === 0 && $adhika))) {
        // padyami may begin and end inside this day (kshaya): then this day is Ugadi
        $nx  = gmdate('Y-m-d', gmmktime(12, 0, 0, $m, $d + 1, $y));
        list($y2, $m2, $d2) = array_map('intval', explode('-', $nx));
        $ti2 = (int) floor(tb_pc_elong(tb_pc_sunrise($y2, $m2, $d2, $lat, $lon)) / 12);
        if ($ti2 >= 1 && $ti2 < 15) {
            $lunar_year = $y;
        }
    }
    $sam = (($lunar_year - 1987) % 60 + 60) % 60;     // 1987-88 was ప్రభవ

    $n = tb_pc_names();
    $paksha = $ti < 15 ? 'శుక్ల' : 'బహుళ';
    if ($ti === 14) {
        $tithi = 'పౌర్ణమి';
    } elseif ($ti === 29) {
        $tithi = 'అమావాస్య';
    } else {
        $tithi = $n['tithi'][$ti % 15];
    }
    $w = (int) gmdate('w', gmmktime(12, 0, 0, $m, $d, $y));

    $out = array(
        'date'       => $ymd,
        'samvatsara' => $n['samvatsara'][$sam],
        'masa'       => ($adhika ? 'అధిక ' : '') . $n['masa'][$masa],
        'masa_index' => $masa,
        'adhika'     => $adhika,
        'paksha'     => $paksha,
        'tithi'      => $tithi,
        'tithi_index'=> $ti,
        'nakshatra'  => $n['nakshatra'][$nk],
        'vaara'      => $n['vaara'][$w],
        'short'      => ($adhika ? 'అధిక ' : '') . $n['masa'][$masa] . ' ' . (($ti === 14 || $ti === 29) ? '' : $paksha . ' ') . $tithi,
        'line'       => $n['samvatsara'][$sam] . ' నామ సంవత్సరం · ' . ($adhika ? 'అధిక ' : '') . $n['masa'][$masa] . ' మాసం · '
                      . $paksha . ' పక్షం · ' . $tithi . ' · ' . $n['nakshatra'][$nk] . ' నక్షత్రం',
    );
    if (function_exists('set_transient')) {
        set_transient($key, $out, 2 * DAY_IN_SECONDS);
    }
    return $out;
}
