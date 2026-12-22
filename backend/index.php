<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
ini_set('display_errors', '0');
set_exception_handler(static function (Throwable $e): void {
    error_log($e->getMessage());
    respond(['error'=>'Request failed'], 500);
});
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
$forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params(['httponly'=>true,'secure'=>$https,'samesite'=>'Lax','path'=>'/']);
$publicRead=$_SERVER['REQUEST_METHOD']==='GET' && in_array(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),['/api/products','/api/homepage'],true);
if (!$publicRead) session_start();
if (!$publicRead && empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$dbPath=getenv('DB_PATH') ?: __DIR__ . '/marketplace.sqlite';
$db = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON');
$db->exec('PRAGMA busy_timeout=5000');
$db->exec('CREATE TABLE IF NOT EXISTS products(id INTEGER PRIMARY KEY,title TEXT NOT NULL,category TEXT NOT NULL,platform TEXT NOT NULL,region TEXT NOT NULL,price REAL NOT NULL,old_price REAL NOT NULL,rating REAL NOT NULL,image TEXT NOT NULL,badge TEXT NOT NULL DEFAULT \'\',description TEXT NOT NULL DEFAULT \'\')');
$db->exec('CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY,email TEXT NOT NULL UNIQUE,password TEXT NOT NULL,created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
$db->exec('CREATE TABLE IF NOT EXISTS orders(id INTEGER PRIMARY KEY,email TEXT NOT NULL,total REAL NOT NULL,created_at TEXT NOT NULL,license_key TEXT NOT NULL DEFAULT \'\',status TEXT NOT NULL DEFAULT \'completed\',cancelled_at TEXT)');
$db->exec('CREATE TABLE IF NOT EXISTS offers(id INTEGER PRIMARY KEY,product_id INTEGER NOT NULL REFERENCES products(id),seller TEXT NOT NULL,price REAL NOT NULL,rating REAL NOT NULL,region TEXT NOT NULL,available INTEGER NOT NULL DEFAULT 1)');
$db->exec('CREATE TABLE IF NOT EXISTS order_items(id INTEGER PRIMARY KEY,order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,product_id INTEGER NOT NULL REFERENCES products(id),offer_id INTEGER REFERENCES offers(id),seller TEXT NOT NULL,quantity INTEGER NOT NULL DEFAULT 1,unit_price REAL NOT NULL,license_key TEXT NOT NULL)');
$db->exec('CREATE TABLE IF NOT EXISTS auth_attempts(id INTEGER PRIMARY KEY,bucket TEXT NOT NULL,created_at INTEGER NOT NULL)');
$db->exec('CREATE INDEX IF NOT EXISTS idx_auth_attempts_bucket_time ON auth_attempts(bucket,created_at)');
$cols=$db->query('PRAGMA table_info(orders)')->fetchAll();
if (!in_array('status', array_column($cols,'name'), true)) $db->exec("ALTER TABLE orders ADD COLUMN status TEXT NOT NULL DEFAULT 'completed'");
if (!in_array('cancelled_at', array_column($cols,'name'), true)) $db->exec('ALTER TABLE orders ADD COLUMN cancelled_at TEXT');
$seedCatalogue = (int)$db->query('SELECT COUNT(*) FROM products')->fetchColumn()===0;
if ($seedCatalogue) {
  $seed=[
   ['Elden Ring','Games','PC','Global',39.99,59.99,4.9,'https://cdn.akamai.steamstatic.com/steam/apps/1245620/header.jpg','BESTSELLER','Explore the Lands Between in this award-winning open-world action RPG.'],
   ['Cyberpunk 2077: Ultimate Edition','Games','PC','Global',34.79,79.99,4.8,'https://cdn.akamai.steamstatic.com/steam/apps/1091500/header.jpg','-57%','Become a cyberpunk in a futuristic open-world adventure.'],
   ['EA SPORTS FC 25','Games','Xbox Series X|S','Europe',29.49,69.99,4.6,'https://shared.fastly.steamstatic.com/store_item_assets/steam/apps/2669320/ec3fb7747fd8080ef53d7686e0d98c5abe1f51f1/header.jpg','HOT DEAL','Experience more ways to win for the club.'],
   ['Red Dead Redemption 2','Games','PC','Global',19.99,59.99,4.9,'https://cdn.akamai.steamstatic.com/steam/apps/1174180/header.jpg','','The end of the wild west era has begun.'],
   ['Minecraft Java & Bedrock Edition','Games','PC','Global',23.95,29.99,4.9,'https://www.minecraft.net/content/dam/minecraftnet/games/minecraft/key-art/New_Key-Art_01.jpg','POPULAR','Create, explore and survive in an infinite blocky world.'],
   ['Grand Theft Auto V: Premium Edition','Games','PlayStation 5','Europe',14.99,39.99,4.7,'https://cdn.akamai.steamstatic.com/steam/apps/271590/header.jpg','','Experience the stories of Franklin, Michael and Trevor.'],
   ['Hogwarts Legacy','Games','PC','Global',26.99,59.99,4.8,'https://cdn.akamai.steamstatic.com/steam/apps/990080/header.jpg','-55%','Experience Hogwarts in the 1800s.'],
   ['The Witcher 3: Wild Hunt','Games','Nintendo Switch','Europe',9.99,39.99,4.9,'https://cdn.akamai.steamstatic.com/steam/apps/292030/header.jpg','','Become a professional monster slayer.'],
   ['Steam Gift Card €20','Gift Cards','PC','Europe',18.75,20,4.8,'https://images.unsplash.com/photo-1550745165-9bc0b252726f?auto=format&fit=crop&w=800&q=85','','Add funds to your Steam Wallet.'],
   ['PlayStation Store Card €50','Gift Cards','PlayStation 5','Europe',46.99,50,4.7,'https://images.unsplash.com/photo-1607853202273-797f1c22a38e?auto=format&fit=crop&w=800&q=85','','Top up your PlayStation account.'],
   ['Xbox Game Pass Ultimate 3 Months','Subscriptions','Xbox Series X|S','Global',32.49,44.99,4.8,'https://images.unsplash.com/photo-1486572788966-cfd3df1f5b42?auto=format&fit=crop&w=800&q=85','','Play hundreds of games on console and PC.'],
   ['Baldur’s Gate 3','Games','PC','Global',49.99,59.99,4.9,'https://cdn.akamai.steamstatic.com/steam/apps/1086940/header.jpg','TOP RATED','Gather your party in a tale of fellowship and betrayal.']
  ];
  $ins=$db->prepare('INSERT INTO products(title,category,platform,region,price,old_price,rating,image,badge,description) VALUES(?,?,?,?,?,?,?,?,?,?)');
  foreach($seed as $p) $ins->execute($p);
}
$artwork=[
'Steam Gift Card €20'=>'https://store.fastly.steamstatic.com/public/images/gift/digital_cards_preview.png',
'PlayStation Store Card €50'=>'https://cdn.startselect.com/production/products/images/ea8d1/62970/1866544631.png?id=17031cb5c8a57eec7ce4829454565727',
'Xbox Game Pass Ultimate 3 Months'=>'https://cdn-dynmedia-1.microsoft.com/is/image/microsoftcorp/Feature-Xbox-Game-Pass-July25%3AVP1-539x349',
'Elden Ring'=>'https://cdn.akamai.steamstatic.com/steam/apps/1245620/header.jpg','Cyberpunk 2077: Ultimate Edition'=>'https://cdn.akamai.steamstatic.com/steam/apps/1091500/header.jpg','EA SPORTS FC 25'=>'https://shared.fastly.steamstatic.com/store_item_assets/steam/apps/2669320/ec3fb7747fd8080ef53d7686e0d98c5abe1f51f1/header.jpg','Red Dead Redemption 2'=>'https://cdn.akamai.steamstatic.com/steam/apps/1174180/header.jpg','Minecraft Java & Bedrock Edition'=>'https://www.minecraft.net/content/dam/minecraftnet/games/minecraft/key-art/New_Key-Art_01.jpg','Grand Theft Auto V: Premium Edition'=>'https://cdn.akamai.steamstatic.com/steam/apps/271590/header.jpg','Hogwarts Legacy'=>'https://cdn.akamai.steamstatic.com/steam/apps/990080/header.jpg','The Witcher 3: Wild Hunt'=>'https://cdn.akamai.steamstatic.com/steam/apps/292030/header.jpg','Baldur’s Gate 3'=>'https://cdn.akamai.steamstatic.com/steam/apps/1086940/header.jpg'];
if ($seedCatalogue) {
    $updateArtwork=$db->prepare('UPDATE products SET image=? WHERE title=?');
    foreach($artwork as $title=>$url) $updateArtwork->execute([$url,$title]);
}
if ((int)$db->query('SELECT COUNT(*) FROM offers')->fetchColumn()===0) {
 $rows=$db->query('SELECT id,price,region FROM products')->fetchAll(); $add=$db->prepare('INSERT INTO offers(product_id,seller,price,rating,region) VALUES(?,?,?,?,?)'); $sellers=['TopKeyStore','DigitalZone','GameWorld'];
 foreach($rows as $product) foreach($sellers as $i=>$seller) $add->execute([(int)$product['id'],$seller,round((float)$product['price']+$i*(1.15+(((int)$product['id']+$i)%3)*0.45),2),round(4.9-$i*0.1,1),$product['region']]);
}
function respond(array $data, int $status=200): never { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function signedIn(): array { if (empty($_SESSION['user_id']) || empty($_SESSION['email'])) respond(['error'=>'Sign in is required'],401); return ['id'=>(int)$_SESSION['user_id'],'email'=>(string)$_SESSION['email']]; }
function beginAuthAttempt(PDO $db, string $email): string { $bucket=hash('sha256',strtolower($email).'|'.(string)($_SERVER['REMOTE_ADDR']??'unknown'));$cutoff=time()-900;$db->prepare('DELETE FROM auth_attempts WHERE created_at < ?')->execute([$cutoff]);$st=$db->prepare('SELECT COUNT(*) FROM auth_attempts WHERE bucket=? AND created_at>=?');$st->execute([$bucket,$cutoff]);if((int)$st->fetchColumn()>=10)respond(['error'=>'Too many sign-in attempts. Try again in 15 minutes.'],429);$db->prepare('INSERT INTO auth_attempts(bucket,created_at) VALUES(?,?)')->execute([$bucket,time()]);return $bucket; }
function clearAuthAttempts(PDO $db, string $bucket): void { $db->prepare('DELETE FROM auth_attempts WHERE bucket=?')->execute([$bucket]); }
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH) ?: '/'; $method=$_SERVER['REQUEST_METHOD']; $input=json_decode(file_get_contents('php://input'),true) ?: [];
if ($method!=='GET' && !hash_equals((string)$_SESSION['csrf_token'],(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))) respond(['error'=>'Invalid request token'],403);
if ($method==='POST' && (!is_array($input) || !is_string($input['email']??'') || !is_string($input['password']??'') || str_contains($input['password']??'', chr(0)))) {
    respond(['error'=>'Invalid request'],422);
}
if ($path==='/api/session' && $method==='GET') { if (empty($_SESSION['user_id'])) respond(['user'=>null,'csrfToken'=>$_SESSION['csrf_token']]); respond(['user'=>['id'=>(int)$_SESSION['user_id'],'email'=>(string)$_SESSION['email']],'csrfToken'=>$_SESSION['csrf_token']]); }
if ($path==='/api/products' && $method==='GET') {
 $sql='SELECT * FROM products WHERE 1=1';$args=[];$q=trim((string)($_GET['q']??''));$cat=trim((string)($_GET['category']??''));$platform=trim((string)($_GET['platform']??''));$region=trim((string)($_GET['region']??''));$min=$_GET['min_price']??'';$max=$_GET['max_price']??'';
 if($q!==''){$sql.=' AND title LIKE ?';$args[]='%'.$q.'%';}if($cat!==''&&$cat!=='All products'){$sql.=' AND category=?';$args[]=$cat;}if($platform!==''&&$platform!=='All platforms'){$sql.=' AND platform=?';$args[]=$platform;}if($region!==''&&$region!=='All regions'){$sql.=' AND region=?';$args[]=$region;}if($min!==''&&is_numeric($min)){$sql.=' AND price>=?';$args[]=(float)$min;}if($max!==''&&is_numeric($max)){$sql.=' AND price<=?';$args[]=(float)$max;}
 $sort=$_GET['sort']??'';if($sort==='price_asc')$sql.=' ORDER BY price ASC';elseif($sort==='price_desc')$sql.=' ORDER BY price DESC';elseif($sort==='rating')$sql.=' ORDER BY rating DESC';else $sql.=' ORDER BY id ASC';$st=$db->prepare($sql);$st->execute($args);$items=$st->fetchAll();$off=$db->prepare('SELECT id,product_id,seller,price,rating,region,available FROM offers WHERE product_id=? AND available=1 ORDER BY price ASC');foreach($items as &$product){$off->execute([(int)$product['id']]);$product['offers']=$off->fetchAll();}unset($product);respond(['data'=>$items]);
}
if ($path==='/api/homepage' && $method==='GET') {
 $locale=(($_GET['lang']??'en')==='lt')?'lt':'en';
 $copy=[
  'en'=>['kicker'=>'YOUR NEXT ADVENTURE STARTS HERE','titleStart'=>'Play more.','titleEnd'=>'Spend less.','description'=>'Discover games, gift cards and subscriptions at prices you’ll love.','proof'=>['Demo marketplace','Demo keys only'],'badgeTitle'=>'DEMO STORE','badgeText'=>'Offers and keys are simulated','dealsEyebrow'=>'DEMO CATALOGUE','dealsTitle'=>'Today’s top deals','dealsSubtitle'=>'Discounts in this demo catalogue','dealsCta'=>'View catalogue','bestEyebrow'=>'POPULAR IN THE CATALOGUE','bestTitle'=>'Top rated games','bestSubtitle'=>'Highest-rated products in this catalogue','categoriesEyebrow'=>'FIND A PRODUCT','categoriesTitle'=>'Browse categories','storeEyebrow'=>'THE MARKETPLACE','storeTitle'=>'Explore the store','storeSubtitle'=>'Compare demo offers from the listed sellers.','benefitTitle'=>'Shop with confidence','benefits'=>[['title'=>'Buyer protection','subtitle'=>'Demo feature','icon'=>'shield'],['title'=>'Instant delivery','subtitle'=>'Demo keys after checkout','icon'=>'bolt'],['title'=>'Top-rated sellers','subtitle'=>'Sample seller offers','icon'=>'star'],['title'=>'Global selection','subtitle'=>'Sample catalogue','icon'=>'globe']],'newsletterTitle'=>'Good games. Great prices.','newsletterSubtitle'=>'Explore the KeyHub demo marketplace.','newsletterCta'=>'Browse all games','products'=>'products'],
  'lt'=>['kicker'=>'KITA ŽAIDIMŲ PATIRTIS PRASIDEDA ČIA','titleStart'=>'Žaiskite daugiau.','titleEnd'=>'Išleiskite mažiau.','description'=>'Atraskite žaidimus, dovanų korteles ir prenumeratas puikiomis kainomis.','proof'=>['Demonstracinė prekyvietė','Tik demonstraciniai raktai'],'badgeTitle'=>'DEMO PARDUOTUVĖ','badgeText'=>'Pasiūlymai ir raktai yra demonstraciniai','dealsEyebrow'=>'DEMONSTRACINIS KATALOGAS','dealsTitle'=>'Šiandienos pasiūlymai','dealsSubtitle'=>'Nuolaidos demonstraciniame kataloge','dealsCta'=>'Naršyti katalogą','bestEyebrow'=>'KATALOGE POPULIARU','bestTitle'=>'Geriausiai įvertinti žaidimai','bestSubtitle'=>'Geriausiai įvertinti šio katalogo produktai','categoriesEyebrow'=>'RASKITE PRODUKTĄ','categoriesTitle'=>'Naršyti kategorijas','storeEyebrow'=>'PREKYVIETĖ','storeTitle'=>'Naršyti parduotuvę','storeSubtitle'=>'Palyginkite demonstracinius pardavėjų pasiūlymus.','benefitTitle'=>'Pirkite užtikrintai','benefits'=>[['title'=>'Pirkėjo apsauga','subtitle'=>'Demonstracinė funkcija','icon'=>'shield'],['title'=>'Momentinis pristatymas','subtitle'=>'Demonstraciniai raktai po atsiskaitymo','icon'=>'bolt'],['title'=>'Geriausi pardavėjai','subtitle'=>'Pavyzdiniai pardavėjų pasiūlymai','icon'=>'star'],['title'=>'Platus pasirinkimas','subtitle'=>'Pavyzdinis katalogas','icon'=>'globe']],'newsletterTitle'=>'Geri žaidimai. Puikios kainos.','newsletterSubtitle'=>'Naršykite KeyHub demonstracinėje prekyvietėje.','newsletterCta'=>'Naršyti žaidimus','products'=>'produktai']
 ];$c=$copy[$locale];
 // Separate catalogue queries feed each block in a single homepage response.
 $dealIds = $db->query('SELECT id FROM products WHERE old_price>price ORDER BY (old_price-price)/old_price DESC,id LIMIT 4')->fetchAll(PDO::FETCH_COLUMN);
 $bestIds = $db->query("SELECT oi.product_id FROM order_items oi JOIN orders o ON o.id=oi.order_id
     WHERE o.status='completed' GROUP BY oi.product_id ORDER BY SUM(oi.quantity) DESC,oi.product_id LIMIT 4")->fetchAll(PDO::FETCH_COLUMN);
 if ($bestIds) {
     $c['bestTitle']=$locale==='lt'?'Perkamiausi produktai':'Best sellers';
     $c['bestSubtitle']=$locale==='lt'?'Pagal užbaigtų demonstracinių užsakymų kiekį':'By units sold in completed demo orders';
 } else {
     $bestIds=$db->query("SELECT id FROM products WHERE category='Games' ORDER BY rating DESC,id LIMIT 4")->fetchAll(PDO::FETCH_COLUMN);
 }
 $cats=$db->query('SELECT category,COUNT(*) total FROM products GROUP BY category ORDER BY category')->fetchAll();
 $icons=['Games'=>'🎮','Gift Cards'=>'🎁','Subscriptions'=>'⚡'];
 $categories=[];
 foreach($cats as $item) {
     $n=(int)$item['total'];
     $noun=$n===1?'product':'products';
     if($locale==='lt') {
         $noun=($n%10===0||($n%100>=11&&$n%100<=19))?'produktų':($n%10===1?'produktas':'produktai');
     }
     $categories[]=['name'=>$item['category'],'icon'=>$icons[$item['category']]??'✦','subtitle'=>"$n $noun"];
 }
 respond(['hero'=>['cta'=>$c['storeTitle'],'kicker'=>$c['kicker'],'titleStart'=>$c['titleStart'],'titleEnd'=>$c['titleEnd'],'description'=>$c['description'],'image'=>'https://images.unsplash.com/photo-1593305841991-05c297ba4575?auto=format&fit=crop&w=1000&q=85','proof'=>$c['proof'],'badgeTitle'=>$c['badgeTitle'],'badgeText'=>$c['badgeText']],'blocks'=>[['id'=>'deals','eyebrow'=>$c['dealsEyebrow'],'title'=>$c['dealsTitle'],'subtitle'=>$c['dealsSubtitle'],'cta'=>$c['dealsCta'],'type'=>'deals','productIds'=>$dealIds],['id'=>'best-sellers','eyebrow'=>$c['bestEyebrow'],'title'=>$c['bestTitle'],'subtitle'=>$c['bestSubtitle'],'type'=>'bestsellers','productIds'=>$bestIds],['id'=>'benefits','title'=>$c['benefitTitle'],'type'=>'benefits','items'=>$c['benefits']],['id'=>'newsletter','title'=>$c['newsletterTitle'],'subtitle'=>$c['newsletterSubtitle'],'type'=>'newsletter','cta'=>$c['newsletterCta']]],'categoryEyebrow'=>$c['categoriesEyebrow'],'categoryTitle'=>$c['categoriesTitle'],'store'=>['eyebrow'=>$c['storeEyebrow'],'title'=>$c['storeTitle'],'subtitle'=>$c['storeSubtitle']],'categories'=>$categories]);
}
if ($path==='/api/register' && $method==='POST') {
 $email=strtolower(trim((string)($input['email']??'')));$password=(string)($input['password']??'');
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<8||strlen($password)>72)respond(['error'=>'Use a valid email and a password of 8 to 72 bytes'],422);
 $bucket=beginAuthAttempt($db,$email);
 try{$hash=password_hash($password,PASSWORD_DEFAULT);$st=$db->prepare('INSERT INTO users(email,password) VALUES(?,?)');$st->execute([$email,$hash]);$_SESSION['user_id']=(int)$db->lastInsertId();$_SESSION['email']=$email;session_regenerate_id(true);clearAuthAttempts($db,$bucket);respond(['user'=>['id'=>$_SESSION['user_id'],'email'=>$email]]);}
 catch(PDOException $e){if(str_contains(strtolower($e->getMessage()),'unique'))respond(['error'=>'An account with this email already exists'],409);throw $e;}
}
if ($path==='/api/login' && $method==='POST') {
 $email=strtolower(trim((string)($input['email']??'')));$password=(string)($input['password']??'');
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)>72)respond(['error'=>'Incorrect email or password'],401);
 $bucket=beginAuthAttempt($db,$email);
 $st=$db->prepare('SELECT id,email,password FROM users WHERE email=?');$st->execute([$email]);$user=$st->fetch();
 if(!$user||!password_verify($password,$user['password']))respond(['error'=>'Incorrect email or password'],401);
 clearAuthAttempts($db,$bucket);$_SESSION['user_id']=(int)$user['id'];$_SESSION['email']=$user['email'];session_regenerate_id(true);respond(['user'=>['id'=>(int)$user['id'],'email'=>$user['email']]]);
}
if ($path==='/api/logout' && $method==='POST') { $_SESSION=[];if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$p['path'],$p['domain']??'',(bool)$p['secure'],(bool)$p['httponly']);}session_destroy();respond(['success'=>true]); }
if ($path==='/api/orders' && $method==='GET') { $user=signedIn();$st=$db->prepare('SELECT id,total,created_at,status,cancelled_at FROM orders WHERE email=? ORDER BY id DESC');$st->execute([$user['email']]);$orders=$st->fetchAll();$itemSt=$db->prepare("SELECT oi.product_id,p.title,p.platform,p.image,oi.seller,oi.quantity,oi.unit_price,CASE WHEN o.status='completed' THEN oi.license_key ELSE '' END AS license_key FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN products p ON p.id=oi.product_id WHERE oi.order_id=? ORDER BY oi.id");foreach($orders as &$order){$itemSt->execute([(int)$order['id']]);$order['items']=$itemSt->fetchAll();}unset($order);respond(['data'=>$orders]); }
if ($path==='/api/orders' && $method==='POST') {
 $user=signedIn();$lines=$input['items']??[];if(!is_array($lines)||!array_is_list($lines)||count($lines)<1||count($lines)>20)respond(['error'=>'Select between 1 and 20 items'],422);$prepared=[];$total=0.0;
 $quantities=[];
 $st=$db->prepare('SELECT p.id,p.title,p.platform,p.image,o.id offer_id,o.seller,o.price FROM products p JOIN offers o ON o.product_id=p.id WHERE p.id=? AND o.id=? AND o.available=1');
 foreach($lines as $line) {
     $pid=$line['product_id']??null;
     $oid=$line['offer_id']??null;
     $qty=$line['quantity']??null;
     if(!is_int($pid)||!is_int($oid)||!is_int($qty)||$qty<1||$qty>10||($quantities[$oid]??0)+$qty>10) {
         respond(['error'=>'Choose 1 to 10 units per offer'],422);
     }
     $quantities[$oid]=($quantities[$oid]??0)+$qty;
     $st->execute([$pid,$oid]);
     $row=$st->fetch();
     if(!$row)respond(['error'=>'A selected seller offer is no longer available'],422);
     $row['quantity']=$qty;
     $total+=(int)round($row['price']*100)*$qty;
     $prepared[]=$row;
 }
 $total/=100;
 $createdAt=date('c');
 $db->beginTransaction();
 try{$st=$db->prepare('INSERT INTO orders(email,total,created_at,license_key,status) VALUES(?,?,?,?,?)');$st->execute([$user['email'],$total,$createdAt,'','completed']);$orderId=(int)$db->lastInsertId();$add=$db->prepare('INSERT INTO order_items(order_id,product_id,offer_id,seller,quantity,unit_price,license_key) VALUES(?,?,?,?,?,?,?)');$created=[];
  foreach($prepared as $row){for($unit=0;$unit<$row['quantity'];$unit++){$key='DEMO-'.strtoupper(bin2hex(random_bytes(6)));$add->execute([$orderId,$row['id'],$row['offer_id'],$row['seller'],1,$row['price'],$key]);$created[]=['image'=>$row['image'],'platform'=>$row['platform'],'product_id'=>(int)$row['id'],'title'=>$row['title'],'seller'=>$row['seller'],'quantity'=>1,'unit_price'=>(float)$row['price'],'license_key'=>$key];}}
  $db->commit();respond(['success'=>true,'id'=>$orderId,'created_at'=>$createdAt,'total'=>$total,'status'=>'completed','items'=>$created]);
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
if (preg_match('#^/api/orders/(\d+)/cancel$#',$path,$m) && $method==='POST') { $user=signedIn();$db->beginTransaction();$st=$db->prepare("UPDATE orders SET status='cancelled',cancelled_at=? WHERE id=? AND email=? AND status='completed'");$st->execute([date('c'),(int)$m[1],$user['email']]);if(!$st->rowCount()){$db->rollBack();respond(['error'=>'Order not found or already cancelled'],404);}$hide=$db->prepare('UPDATE order_items SET license_key=\'\' WHERE order_id=?');$hide->execute([(int)$m[1]]);$db->commit();respond(['success'=>true,'status'=>'cancelled']); }
respond(['error'=>'Not found'],404);
