<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require __DIR__.'/rental.php';
require __DIR__.'/ai.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    $m=$_SERVER['REQUEST_METHOD'];$r=$_GET['resource']??'';
    if($r==='login' && $m==='POST'){
        $b=body();$u=field($b,'username',60);$p=field($b,'password',255);
        $row=query('SELECT * FROM users WHERE username=?',[$u])->fetch();
        if(!$row || !password_verify($p,$row['password_hash']))fail(401,'Nama pengguna atau kata sandi salah.');
        session_regenerate_id(true);$_SESSION['user']=$row['username'];$_SESSION['csrf']=bin2hex(random_bytes(32));
        send(['user'=>$_SESSION['user'],'csrf'=>$_SESSION['csrf']]);
    }
    if($r==='session' && $m==='GET'){
        requireUser();send(['user'=>$_SESSION['user'],'csrf'=>$_SESSION['csrf']]);
    }
    requireUser($m!=='GET');
    if($r==='logout' && $m==='POST'){
        $_SESSION=[];session_destroy();send(['message'=>'Berhasil keluar.']);
    }
    if($r==='equipment' && $m==='GET')send(['data'=>query('SELECT * FROM equipment ORDER BY category,name')->fetchAll()]);
    if($r==='equipment' && $m==='POST'){
        $data=equipmentInput(body());$id=tx(function()use($data){query('INSERT INTO equipment(name,category,capacity,stock) VALUES(?,?,?,?)',$data);return (int)db()->lastInsertId();});
        send(['id'=>$id,'message'=>'Alat berhasil ditambahkan.'],201);
    }
    if($r==='equipment' && $m==='PUT'){
        $id=intField($_GET['id']??null,1,2147483647,'ID alat');$data=equipmentInput(body());
        tx(function()use($id,$data){
            if(!query('SELECT id FROM equipment WHERE id=?',[$id])->fetch())fail(404,'Alat tidak ditemukan.');
            $today=date('Y-m-d');
            $end=query("SELECT MAX(return_date) AS last_day FROM rentals WHERE status IN ('dipesan','diambil')")->fetch()['last_day']??$today;
            $av=array_column(availability($today,max($today,$end)),null,'id');
            if($data[3]<$av[$id]['reserved_peak'])fail(409,'Stok tidak boleh kurang dari kebutuhan reservasi aktif.');
            query('UPDATE equipment SET name=?,category=?,capacity=?,stock=? WHERE id=?',array_merge($data,[$id]));
        });send(['message'=>'Data alat berhasil diperbarui.']);
    }
    if($r==='availability' && $m==='GET'){[$a,$z]=dates($_GET);send(['data'=>availability($a,$z)]);}
    if($r==='rentals' && $m==='POST')send(createRental(body()),201);
    if($r==='rentals' && $m==='GET')send(['data'=>rentalList("WHERE r.status IN ('dipesan','diambil')")]);
    if($r==='status' && $m==='PATCH'){
        $id=intField($_GET['id']??null,1,2147483647,'ID pesanan');send(changeStatus($id,field(body(),'status',20)));
    }
    if($r==='history' && $m==='GET'){
        $hp=phone($_GET['phone']??null);send(['data'=>rentalList('WHERE r.phone=?',[$hp])]);
    }
    if($r==='ai' && $m==='POST')send(suggest(body()));
    if(in_array($r,['login','session','logout','equipment','availability','rentals','status','history','ai'],true))fail(405,'Metode tidak didukung.');
    fail(404,'Endpoint tidak ditemukan.');
} catch(ApiError $e){send(['error'=>['message'=>$e->getMessage()]],$e->status);}
catch(PDOException $e){
    if((string)$e->getCode()==='23000')send(['error'=>['message'=>'Data bertentangan atau nama alat sudah digunakan.']],409);
    error_log('CampRent database error: '.$e->getCode());
    send(['error'=>['message'=>'Database tidak dapat diakses. Periksa MySQL dan konfigurasi lokal.']],500);
} catch(Throwable $e){error_log('CampRent error: '.get_class($e));send(['error'=>['message'=>'Terjadi galat server. Silakan coba lagi.']],500);}
