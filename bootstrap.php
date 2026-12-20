<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
function config(): array {
    static $cfg;
    if ($cfg === null) {
        $cfg = require __DIR__.'/config.example.php';
        if (is_file(__DIR__.'/config.local.php')) {
            $cfg = array_replace($cfg, require __DIR__.'/config.local.php');
        }
    }
    return $cfg;
}
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $c = config();
        $pdo = new PDO("mysql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
    }
    return $pdo;
}
class ApiError extends RuntimeException {
    public int $status;
    public function __construct(int $status, string $message) { parent::__construct($message); $this->status=$status; }
}
function fail(int $status,string $message): void { throw new ApiError($status,$message); }
function send(array $data,int $status=200): void {
    http_response_code($status);
    echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function body(): array {
    try { $v=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR); }
    catch (Throwable $e) { fail(400,'JSON tidak valid.'); }
    if (!is_array($v) || array_is_list($v)) fail(422,'Isi permintaan harus berupa objek JSON.');
    return $v;
}
function field(array $b,string $k,int $max): string {
    $v=$b[$k]??null;
    if (!is_string($v) || trim($v)==='' || strlen(trim($v))>$max) fail(422,"Kolom $k wajib diisi (maksimal $max byte).");
    return trim($v);
}
function intField($v,int $min,int $max,string $label): int {
    if (filter_var($v,FILTER_VALIDATE_INT)===false || is_bool($v) || (int)$v<$min || (int)$v>$max) fail(422,"$label tidak valid.");
    return (int)$v;
}
function dateField($v): string {
    if(!is_string($v) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)) fail(422,'Tanggal harus berformat YYYY-MM-DD.');
    $p=explode('-',$v);
    if(!checkdate((int)$p[1],(int)$p[2],(int)$p[0])) fail(422,'Tanggal tidak valid.');
    return $v;
}
function dates(array $b): array {
    $a=dateField($b['pickup_date']??null);$z=dateField($b['return_date']??null);
    if($a<date('Y-m-d') || $z<$a || (new DateTimeImmutable($a))->diff(new DateTimeImmutable($z))->days>365) fail(422,'Tanggal ambil tidak boleh lampau, tanggal kembali tidak boleh mendahului tanggal ambil, maksimal 365 hari.');
    return [$a,$z];
}
function requireUser(bool $write=false): void {
    if(empty($_SESSION['user'])) fail(401,'Silakan masuk sebagai petugas.');
    if($write && !hash_equals($_SESSION['csrf']??'',$_SERVER['HTTP_X_CSRF_TOKEN']??'')) fail(403,'Token sesi tidak sah.');
}
function query(string $sql,array $args=[]): PDOStatement {
    $s=db()->prepare($sql);$s->execute($args);return $s;
}
function tx(callable $f) {
    $pdo=db();$pdo->beginTransaction();
    try {
        query('SELECT id FROM booking_mutex WHERE id=1 FOR UPDATE')->fetch();
        $r=$f();$pdo->commit();return $r;
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack();throw $e; }
}
