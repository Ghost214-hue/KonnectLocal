<?php
/**
 * KonnectLocal — sample-data seeder (dev/demo only).
 *
 * Seeds: 1 admin, 4 providers (1 unverified → verification queue), 4 customers
 * (1 suspended → suspend toggle), each with an ONLINE profile picture URL;
 * ~10 services (approved + pending), 3 bookings, 2 reviews, 1 message thread,
 * 1 pending verification.
 *
 * Passwords use PASSWORD_BCRYPT exactly like backend/api/auth/register.php, so
 * every credential below logs in the same way a real signup does.
 *
 * Idempotent: re-running overwrites seeded users (matched by email), clears
 * that user's child rows first, then re-seeds. Only seeded demo accounts touched.
 *
 * Usage:
 *   /opt/lampp/bin/php backend/seed/seed_sample_data.php              # live insert
 *   /opt/lampp/bin/php backend/seed/seed_sample_data.php --dry-run    # print credentials, no DB
 *   (if php needs the socket: -d mysqli.default_socket=/opt/lampp/var/mysql/mysql.sock)
 */
$dryRun = in_array('--dry-run', $argv, true);
$db = ['host'=>'localhost','socket'=>'/opt/lampp/var/mysql/mysql.sock','dbname'=>'skillbridge','user'=>'root','pass'=>''];

// [email, full_name, role, plain_password, is_suspended, is_verified, business_name]
$users = [
    ['admin@konnectlocal.test',        'Alex Morgan',       'admin',    'Admin$123!',     0, 1, null],
    ['mike.rodriguez@provider.test',   'Mike Rodriguez',    'provider', 'Provider$123!',  0, 1, 'Rodriguez Plumbing'],
    ['lisa.wong@provider.test',        'Lisa Wong',         'provider', 'Provider$123!',  0, 1, 'Wong Electrical'],
    ['tom.oyama@provider.test',        'Tom Oyama',         'provider', 'Provider$123!',  0, 1, 'Oya Cleaners'],
    ['ana.silva@provider.test',        'Ana Silva',         'provider', 'Provider$123!',  0, 0, 'Paws & Claws'], // unverified
    ['sarah.miller@customer.test',     'Sarah Miller',      'customer', 'Customer$123!',  0, 1, null],
    ['james.rod@customer.test',        'James Rodriguez',   'customer', 'Customer$123!',  0, 1, null],
    ['maya.patel@customer.test',       'Maya Patel',        'customer', 'Customer$123!',  0, 1, null],
    ['derek.void@customer.test',       'Derek Void',        'customer', 'Suspended$123!', 1, 0, null], // suspended
];
// Online profile-picture URLs (stable pravatar endpoints).
$pics = [
    'admin@konnectlocal.test'=>'https://i.pravatar.cc/150?img=32',
    'mike.rodriguez@provider.test'=>'https://i.pravatar.cc/150?img=39',
    'lisa.wong@provider.test'=>'https://i.pravatar.cc/150?img=40',
    'tom.oyama@provider.test'=>'https://i.pravatar.cc/150?img=41',
    'ana.silva@provider.test'=>'https://i.pravatar.cc/150?img=42',
    'sarah.miller@customer.test'=>'https://i.pravatar.cc/150?img=33',
    'james.rod@customer.test'=>'https://i.pravatar.cc/150?img=34',
    'maya.patel@customer.test'=>'https://i.pravatar.cc/150?img=35',
    'derek.void@customer.test'=>'https://i.pravatar.cc/150?img=36',
];
/* SEED_DATA_CONTINUES */

// Services per provider: [title, category, price, description, is_active, status]
$services = [
    'mike.rodriguez@provider.test' => [
        ['Leaky Faucet Repair',        'Plumbing',  120, 'Fix dripping kitchen faucets quickly.',        1, 'active'],
        ['Full Bathroom Plumbing',     'Plumbing',  450, 'Complete bathroom install & repair.',         1, 'active'],
        ['Drain Cleaning',             'Plumbing',  200, 'Unclog sinks, tubs and toilets.',               0, 'pending'],
    ],
    'lisa.wong@provider.test' => [
        ['Electrical Outlet Installation', 'Electrical', 180, 'Install or replace standard outlets.',      1, 'active'],
        ['Ceiling Fan Wiring',         'Electrical', 150, 'Mount and wire ceiling fans safely.',         1, 'active'],
    ],
    'tom.oyama@provider.test' => [
        ['Deep House Cleaning', 'Cleaning', 320, 'Full interior deep clean.',                          1, 'active'],
        ['Move-Out Cleaning',   'Cleaning', 400, 'End-of-lease deep clean.',                           1, 'active'],
    ],
    'ana.silva@provider.test' => [
        ['Daily Dog Walk (30 min)', 'Pet Care', 25, '30-minute walk for your dog(s).',   1, 'active'],
        ['Overnight Pet Sitting',   'Pet Care', 60, 'Stay-at-home pet care overnight.',  0, 'pending'],
    ],
];
// [customerEmail, providerEmail, serviceTitle, date, time, status, total, payment_status]
$bookings = [
    ['sarah.miller@customer.test','mike.rodriguez@provider.test','Leaky Faucet Repair','2024-09-10','10:00','completed',120,'paid'],
    ['james.rod@customer.test','lisa.wong@provider.test','Electrical Outlet Installation','2024-09-20','14:00','pending',180,'unpaid'],
    ['maya.patel@customer.test','tom.oyama@provider.test','Deep House Cleaning','2025-01-05','09:00','completed',320,'paid'],
];
// [bookingIndex, reviewerEmail, revieweeEmail, rating, comment]
$reviews = [
    [0,'sarah.miller@customer.test','mike.rodriguez@provider.test',5,'Mike fixed my kitchen leak in 30 min — true hero!'],
    [2,'maya.patel@customer.test','tom.oyama@provider.test',4,'Tom left my house sparkling, will book again.'],
];
// [fromEmail, toEmail, text]
$messages = [
    ['sarah.miller@customer.test','mike.rodriguez@provider.test','Hi Mike — can you fix a dripping kitchen faucet tomorrow?'],
    ['mike.rodriguez@provider.test','sarah.miller@customer.test','Yes! I am free tomorrow morning around 10am.'],
];
// [email, type, status, documents(json)]
$verifications = [
    ['ana.silva@provider.test','provider','pending','["Business registration.pdf","ID card.jpg"]'],
];

// ── Helpers ─────────────────────────────────────────────────────────
function db_connect(array $db) {
    $m = mysqli_init();
    if (!($m instanceof mysqli)) { return [null, 'mysqli_init failed']; }
    @mysqli_real_connect($m, $db['host'], $db['user'], $db['pass'], $db['dbname'], 3306, $db['socket']);
    if ($m->connect_errno) return [null, $m->connect_error];
    mysqli_set_charset($m, 'utf8mb4');
    return [$m, null];
}
function tableExists(mysqli $m, string $t): bool {
    $r = $m->query("SHOW TABLES LIKE '".$m->real_escape_string($t)."'"); return (bool)$r && $r->num_rows>0;
}
function colExists(mysqli $m, string $t, string $c): bool {
    $r = $m->query("SHOW COLUMNS FROM `$t` LIKE '".$m->real_escape_string($c)."'"); return (bool)$r && $r->num_rows>0;
}
function firstExisting(mysqli $m, string $t, array $cols): ?string {
    foreach ($cols as $c) { if (colExists($m,$t,$c)) return $c; } return null;
}
function userIdByEmail(mysqli $m, string $email): ?int {
    $s=$m->prepare('SELECT id FROM users WHERE email = ?'); if(!$s) return null;
    $s->bind_param('s',$email); $s->execute(); $s->store_result();
    if($s->num_rows===0){$s->close();return null;}
    $s->bind_result($id); $s->fetch(); $s->close(); return (int)$id;
}
function execStmt(mysqli $m, string $sql, string $types, array $params): bool {
    $s=$m->prepare($sql); if(!$s) return false;
    if($params){$s->bind_param($types,...$params);}
    $ok=$s->execute(); $s->close(); return $ok;
}
/* LIVE_RUN_BELOW */

if ($dryRun) {
    echo "== KonnectLocal sample-data  (dry-run: nothing written) ==\n";
    printf("  %-32s %-9s %-14s %s %s\n", 'email', 'role', 'password', 'verified', 'suspended');
    foreach ($users as $u) {
        [$email,$name,$role,$pwd,$suspended,$verified,$bn] = $u;
        printf("  %-32s %-9s %-14s %s %s\n", $email,$role,$pwd,$verified?'1':'0',$suspended?'1':'0');
    }
    $ns = 0; foreach ($services as $p => $arr) { $ns += count($arr); }
    echo "\nPlan: users=".count($users)." services=$ns bookings=".count($bookings)
       ." reviews=".count($reviews)." messages=".count($messages)." verifications=".count($verifications)."\n";
    exit(0);
}

[$m, $err] = db_connect($db);
if ($err) { fwrite(STDERR, "MySQL connection FAILED: $err\nStart MySQL first, e.g.:\n  sudo /opt/lampp/lampp startmysql\n"); exit(1); }
$now = date('Y-m-d H:i:s');
$counts = ['users'=>0,'services'=>0,'bookings'=>0,'reviews'=>0,'messages'=>0,'verifications'=>0,'skipped_tables'=>[]];
$userId = [];

foreach ($users as $u) {
    [$email,$name,$role,$pwd,$suspended,$verified,$business] = $u;
    $id = userIdByEmail($m, $email);
    if ($id) {
        if (tableExists($m,'reviews'))       execStmt($m,'DELETE FROM reviews WHERE reviewer_id=? OR reviewee_id=?','ii',[$id,$id]);
        if (tableExists($m,'messages'))      execStmt($m,'DELETE FROM messages WHERE from_user_id=? OR to_user_id=?','ii',[$id,$id]);
        if (tableExists($m,'bookings'))      execStmt($m,'DELETE FROM bookings WHERE provider_id=? OR customer_id=?','ii',[$id,$id]);
        if (tableExists($m,'services'))      execStmt($m,'DELETE FROM services WHERE provider_id='.(int)$id,null,[]);
        if (tableExists($m,'verifications')) execStmt($m,'DELETE FROM verifications WHERE user_id='.(int)$id,null,[]);
    }
    $hash = password_hash($pwd, PASSWORD_BCRYPT);
    $set = "email=?, full_name=?, password_hash=?, role=?";
    $types = 'ssss'; $params = [$email,$name,$hash,$role];
    if (colExists($m,'users','profile_picture')) { $set.=", profile_picture=?"; $types.='s'; $params[]=$pics[$email]; }
    if (colExists($m,'users','is_suspended'))     { $set.=", is_suspended=?";    $types.='i'; $params[]=(int)$suspended; }
    if (colExists($m,'users','is_verified'))      { $set.=", is_verified=?";     $types.='i'; $params[]=(int)$verified; }
    if (colExists($m,'users','business_name'))    { $set.=", business_name=?";   $types.='s'; $params[]=($business ?? ''); }
    if (colExists($m,'users','created_at'))       { $set.=", created_at=?";      $types.='s'; $params[]=$now; }
    if ($id) { $sql = "UPDATE users SET $set WHERE id=".(int)$id; }
    else {
        $cols=['email','full_name','password_hash','role']; $ph='?,?,?,?';
        if (colExists($m,'users','profile_picture')) { $cols[]='profile_picture'; $ph.=',?'; }
        if (colExists($m,'users','is_suspended'))     { $cols[]='is_suspended'; $ph.=',?'; }
        if (colExists($m,'users','is_verified'))      { $cols[]='is_verified'; $ph.=',?'; }
        if (colExists($m,'users','business_name'))    { $cols[]='business_name'; $ph.=',?'; }
        if (colExists($m,'users','created_at'))       { $cols[]='created_at'; $ph.=',?'; }
        $sql = "INSERT INTO users (`".implode('`,`',$cols)."`) VALUES ($ph)";
    }
    if (execStmt($m,$sql,$types,$params)) { $counts['users']++; }
    $userId[$email] = userIdByEmail($m, $email);
}
/* SEED_SERVICES */

if (tableExists($m,'services')) {
    $titleCol = firstExisting($m,'services',['name','title','service_name']);
    $pcol     = firstExisting($m,'services',['provider_id','user_id']);
    $pricol   = firstExisting($m,'services',['price','base_price','hourly_rate']);
    $hasStatus = colExists($m,'services','status');
    $hasActive = colExists($m,'services','is_active');
    $hasCat    = colExists($m,'services','category');
    $hasDesc   = colExists($m,'services','description');
    $hasCreated= colExists($m,'services','created_at');
    foreach ($services as $providerEmail => $list) {
        $pid = $userId[$providerEmail] ?? null; if (!$pid) continue;
        foreach ($list as $s) {
            [$title,$cat,$price,$desc,$active,$status] = $s;
            $cols=[]; $ph=[]; $types=''; $params=[];
            if ($pcol)        { $cols[]="`$pcol`";   $ph[]='?'; $types.='i'; $params[]=$pid; }
            if ($titleCol)    { $cols[]="`$titleCol`";$ph[]='?'; $types.='s'; $params[]=$title; }
            if ($hasDesc)     { $cols[]='`description`';$ph[]='?'; $types.='s'; $params[]=$desc; }
            if ($hasCat)      { $cols[]='`category`';$ph[]='?'; $types.='s'; $params[]=$cat; }
            if ($pricol)      { $cols[]="`$pricol`";$ph[]='?'; $types.='d'; $params[]=$price; }
            if ($hasStatus)   { $cols[]='`status`';$ph[]='?'; $types.='s'; $params[]=$status; }
            if ($hasActive)   { $cols[]='`is_active`';$ph[]='?'; $types.='i'; $params[]=$active; }
            if ($hasCreated)  { $cols[]='`created_at`';$ph[]='?'; $types.='s'; $params[]=$now; }
            if (!empty($cols)) {
                if (execStmt($m,'INSERT INTO services ('.implode(',',$cols).') VALUES ('.implode(',',$ph).')',$types,$params)) $counts['services']++;
            }
        }
    }
} else { $counts['skipped_tables'][]='services'; }

/* BOOKINGS */
$bookingId = [];
if (tableExists($m,'bookings')) {
    $hasPay = colExists($m,'bookings','payment_status');
    foreach ($bookings as $i => $b) {
        [$ce,$pe,$title,$date,$time,$status,$total,$paystat] = $b;
        $cid=$userId[$ce]??0; $pid=$userId[$pe]??0; $sid = null;
        if ($titleCol && $pcol) {
            $q = $m->prepare("SELECT id FROM services WHERE `$pcol`=? AND `$titleCol`=? LIMIT 1");
            if ($q) { $q->bind_param('is',$pid,$title); $q->execute(); $r=$q->get_result();
                if ($r && $r->num_rows>0) $sid=(int)$r->fetch_assoc()['id']; $q->close(); }
        }
        $cols=['customer_id','provider_id','service_id','booking_date','booking_time','status','total_amount'];
        $ph='?,?,?,?,?,?,?'; $types='iiisssd'; $params=[$cid,$pid,(int)$sid,$date,$time,$status,$total];
        if ($hasPay) { $cols[]='payment_status'; $ph.=',?'; $types.='s'; $params[]=$paystat; }
        if (colExists($m,'bookings','created_at')) { $cols[]='created_at'; $ph.=',?'; $types.='s'; $params[]=$now; }
        if (execStmt($m,'INSERT INTO bookings ('.implode(',',$cols).') VALUES ('.$ph.')',$types,$params)) {
            $counts['bookings']++; $bookingId[$i]=$m->insert_id;
        }
    }
} else { $counts['skipped_tables'][]='bookings'; }
/* SEED_REVIEWS */

if (tableExists($m,'reviews')) {
    foreach ($reviews as $r) {
        [$bi,$revEmail,$reeEmail,$rating,$comment] = $r;
        $rid=$userId[$revEmail]??0; $reid=$userId[$reeEmail]??0; $bid=$bookingId[$bi]??0;
        $sql='INSERT INTO reviews (booking_id,reviewer_id,reviewee_id,rating,comment,created_at) VALUES (?,?,?,?,?,?)';
        if (execStmt($m,$sql,'iiisss',[$bid,$rid,$reid,$rating,$comment,$now])) $counts['reviews']++;
    }
} else { $counts['skipped_tables'][]='reviews'; }

if (tableExists($m,'messages')) {
    foreach ($messages as $row) {
        [$fe,$te,$text] = $row;
        $fid=$userId[$fe]??0; $tid=$userId[$te]??0;
        $sql='INSERT INTO messages (from_user_id,to_user_id,message,created_at) VALUES (?,?,?,?)';
        if (execStmt($m,$sql,'iiss',[$fid,$tid,$text,$now])) $counts['messages']++;
    }
} else { $counts['skipped_tables'][]='messages'; }

if (tableExists($m,'verifications')) {
    foreach ($verifications as $v) {
        [$email,$type,$status,$docs] = $v;
        $uid=$userId[$email]??0;
        $sql='INSERT INTO verifications (user_id,type,status,documents,created_at) VALUES (?,?,?,?,?)';
        if (execStmt($m,$sql,'issss',[$uid,$type,$status,$docs,$now])) $counts['verifications']++;
    }
} else { $counts['skipped_tables'][]='verifications'; }

$m->close();
echo "== Seed complete ==\n";
foreach ($counts as $k=>$v) { if ($k==='skipped_tables') continue; echo "  $k: $v\n"; }
if (!empty($counts['skipped_tables'])) echo "  (skipped tables: ".implode(', ', $counts['skipped_tables']).")\n";
echo "Re-run anytime to refresh this demo data (idempotent).\n";
/* LIVE_RUN_DONE */




