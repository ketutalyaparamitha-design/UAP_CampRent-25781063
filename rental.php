<?php
// Tanggal ambil dan kembali sama-sama dihitung sebagai hari pemakaian.
function availability(string $a,string $z): array {
    $tools=query('SELECT * FROM equipment ORDER BY category,name')->fetchAll();
    $today=date('Y-m-d');
    $rows=query("SELECT ri.equipment_id,ri.qty,r.pickup_date,r.return_date,r.status
      FROM rental_items ri JOIN rentals r ON ri.rental_id=r.id
      WHERE r.status IN ('dipesan','diambil') AND r.pickup_date<=?
      AND (r.return_date>=? OR (r.status='diambil' AND r.return_date<?))",[$z,$a,$today])->fetchAll();
    $events=[];
    foreach($rows as $r){
        $start=max($a,$r['pickup_date']);
        $end=$r['status']==='diambil' && $r['return_date']<$today ? $z : min($z,$r['return_date']);
        if($start>$end) continue;
        $after=(new DateTimeImmutable($end))->modify('+1 day')->format('Y-m-d');
        $id=(int)$r['equipment_id'];$n=(int)$r['qty'];
        $events[$id][$start]=($events[$id][$start]??0)+$n;
        $events[$id][$after]=($events[$id][$after]??0)-$n;
    }
    foreach($tools as &$t) {
        $ev=$events[$t['id']]??[];ksort($ev);$used=0;$peak=0;
        foreach($ev as $delta){$used+=$delta;$peak=max($peak,$used);}
        $t['id']=(int)$t['id'];$t['stock']=(int)$t['stock'];
        $t['reserved_peak']=$peak;$t['available']=max(0,$t['stock']-$peak);
    }
    unset($t);return $tools;
}
function phone($v): string {
    if(!is_string($v)) fail(422,'Nomor HP tidak valid.');
    $v=preg_replace('/[\s-]/','',trim($v));
    if(str_starts_with($v,'+62'))$v='0'.substr($v,3);
    else if(str_starts_with($v,'62'))$v='0'.substr($v,2);
    if(!preg_match('/^08\d{7,13}$/D',$v))fail(422,'Nomor HP harus berupa nomor Indonesia, misalnya 081234567890.');
    return $v;
}
function rentalList(string $where='',array $args=[]): array {
    $rows=query("SELECT r.*,(r.status IN ('dipesan','diambil') AND r.return_date<CURDATE()) AS overdue,
        (r.actual_return IS NOT NULL AND r.actual_return>r.return_date) AS returned_late
        FROM rentals r ".$where." ORDER BY overdue DESC,r.return_date ASC,r.id ASC",$args)->fetchAll();
    foreach($rows as &$r){
        $r['items']=query('SELECT ri.equipment_id,e.name,ri.qty FROM rental_items ri JOIN equipment e ON e.id=ri.equipment_id WHERE ri.rental_id=?',[$r['id']])->fetchAll();
        $r['overdue']=(bool)$r['overdue'];$r['returned_late']=(bool)$r['returned_late'];
    }
    unset($r);return $rows;
}
function equipmentInput(array $b): array {
    $name=field($b,'name',100);$cat=field($b,'category',30);
    if(!in_array($cat,['Tenda','Tas','Kompor','Lainnya'],true))fail(422,'Jenis alat tidak valid.');
    $cap=trim(is_string($b['capacity']??null)?$b['capacity']:'');
    if(strlen($cap)>60 || (in_array($cat,['Tenda','Tas'],true)&&$cap===''))fail(422,'Kapasitas wajib untuk tenda dan tas, maksimal 60 byte.');
    return [$name,$cat,$cap,intField($b['stock']??null,0,10000,'Stok')];
}
function createRental(array $b): array {
    $name=field($b,'customer',100);$hp=phone($b['phone']??null);[$a,$z]=dates($b);
    if(!isset($b['items']) || !is_array($b['items']) || count($b['items'])<1 || count($b['items'])>100)fail(422,'Pilih minimal satu alat.');
    $wanted=[];
    foreach($b['items'] as $i){
        if(!is_array($i))fail(422,'Item tidak valid.');
        $id=intField($i['equipment_id']??null,1,2147483647,'ID alat');$qty=intField($i['qty']??null,1,10000,'Jumlah');
        $wanted[$id]=($wanted[$id]??0)+$qty;
    }
    return tx(function()use($name,$hp,$a,$z,$wanted){
        $available=array_column(availability($a,$z),null,'id');
        foreach($wanted as $id=>$qty){
            if(!isset($available[$id]))fail(422,'Alat tidak ditemukan.');
            if($qty>$available[$id]['available'])fail(409,'Stok '.$available[$id]['name'].' tidak mencukupi pada tanggal tersebut. Tersedia '.$available[$id]['available'].'.');
        }
        query('INSERT INTO rentals(customer,phone,pickup_date,return_date) VALUES(?,?,?,?)',[$name,$hp,$a,$z]);
        $id=(int)db()->lastInsertId();
        foreach($wanted as $item=>$qty)query('INSERT INTO rental_items VALUES(?,?,?)',[$id,$item,$qty]);
        return ['id'=>$id,'status'=>'dipesan','message'=>'Pesanan berhasil disimpan.'];
    });
}
function changeStatus(int $id,string $next): array {
    return tx(function()use($id,$next){
        $r=query('SELECT * FROM rentals WHERE id=? FOR UPDATE',[$id])->fetch();
        if(!$r)fail(404,'Pesanan tidak ditemukan.');
        $allowed=['dipesan'=>['diambil','batal'],'diambil'=>['kembali'],'kembali'=>[],'batal'=>[]];
        if(!in_array($next,$allowed[$r['status']],true))fail(409,'Perubahan status tidak diperbolehkan.');
        if($next==='diambil'){
            $today=date('Y-m-d');
            if($today<$r['pickup_date'] || $today>$r['return_date'])fail(409,'Pengambilan harus berada pada periode pesanan; batalkan dan buat pesanan baru jika tanggal terlewat.');
            $items=query('SELECT equipment_id,qty FROM rental_items WHERE rental_id=?',[$id])->fetchAll();
            $available=array_column(availability($today,$r['return_date']),null,'id');
            // Reservasi sendiri sudah dihitung. Cek alat fisik yang masih dipegang.
            foreach($items as $i){
                $stock=(int)$available[$i['equipment_id']]['stock'];
                $held=(int)query("SELECT COALESCE(SUM(ri.qty),0) AS n FROM rental_items ri JOIN rentals rr ON rr.id=ri.rental_id WHERE rr.status='diambil' AND ri.equipment_id=?",[$i['equipment_id']])->fetch()['n'];
                if($held+(int)$i['qty']>$stock)fail(409,'Alat masih berada pada penyewa lain.');
            }
        }
        query('UPDATE rentals SET status=?,actual_return=? WHERE id=?',[$next,$next==='kembali'?date('Y-m-d'):null,$id]);
        return ['id'=>$id,'status'=>$next,'message'=>'Status berhasil diperbarui.'];
    });
}
