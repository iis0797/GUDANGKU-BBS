<?php
declare(strict_types=1);
require_once __DIR__.'/config.php';
class ApiError extends Exception {
    public function __construct(public int $status, public string $errorCode, string $message) { parent::__construct($message); }
}
final class GudangService {
    public function __construct(private PDO $pdo) {}
    public function listBahan(array $query): array {
        $status=$query['status']??'';
        if(!in_array($status,['','aman','menipis'],true)) throw new ApiError(400,'INVALID_STATUS','status harus aman/menipis');
        $where=[];$params=[];
        if(isset($query['kategori_id'])&&$query['kategori_id']!==''){ $where[]='b.kategori_id = ?';$params[]=(int)$query['kategori_id']; }
        if($status==='aman')$where[]='b.stok > b.safety_stock';
        if($status==='menipis')$where[]='b.stok <= b.safety_stock';
        $sql="SELECT b.id,b.kode_bahan,b.nama_bahan,b.kategori_id,b.satuan_id,k.nama_kategori kategori,s.nama_satuan satuan,b.stok,b.safety_stock,CASE WHEN b.stok<=b.safety_stock THEN 'menipis' ELSE 'aman' END status_stok FROM bahan_baku b JOIN kategori k ON b.kategori_id=k.id JOIN satuan s ON b.satuan_id=s.id";
        if($where)$sql.=' WHERE '.implode(' AND ',$where);
        $sql.=' ORDER BY b.kode_bahan';
        $q=$this->pdo->prepare($sql);$q->execute($params); $data=$q->fetchAll();
        foreach($data as &$r){foreach(['id','kategori_id','satuan_id','stok','safety_stock'] as $key)$r[$key]=(int)$r[$key];} unset($r);
        return ['data'=>$data,'meta'=>['page'=>1,'total'=>count($data)]];
    }
    public function saveBahan(array $x,?int $id=null): array {
        $kode=trim((string)($x['kode_bahan']??''));$nama=trim((string)($x['nama_bahan']??''));
        $stok=filter_var($x['stok']??null,FILTER_VALIDATE_INT);$safety=filter_var($x['safety_stock']??null,FILTER_VALIDATE_INT);
        if($kode===''||$nama===''||$stok===false||$safety===false||$stok<0||$safety<0||$stok===null||$safety===null)throw new ApiError(422,'INVALID_BAHAN','Lengkapi data dan stok nonnegatif.');
        // Validasi ukuran sesuai skema database sebelum INSERT atau UPDATE.
        if(preg_match('/\A.{1,30}\z/us',$kode)!==1)
            throw new ApiError(422,'INVALID_BAHAN','Kode bahan maksimal 30 karakter.');
        if(preg_match('/\A.{1,120}\z/us',$nama)!==1)
            throw new ApiError(422,'INVALID_BAHAN','Nama bahan maksimal 120 karakter.');
        $params=[$kode,$nama,(int)($x['kategori_id']??0),(int)($x['satuan_id']??0),$stok,$safety];
        try{
            if($id===null){$q=$this->pdo->prepare('INSERT INTO bahan_baku(kode_bahan,nama_bahan,kategori_id,satuan_id,stok,safety_stock) VALUES (?,?,?,?,?,?)');$q->execute($params);$id=(int)$this->pdo->lastInsertId();}
            else{
                // Jangan menimpa stok yang telah berubah sejak form edit dibuka.
                $expected=filter_var($x['expected_stok']??null,FILTER_VALIDATE_INT);
                if($expected===false||$expected===null||$expected<0)
                    throw new ApiError(422,'EXPECTED_STOCK_REQUIRED','Buka ulang form edit untuk mendapatkan stok terkini.');
                $this->pdo->beginTransaction();
                $chk=$this->pdo->prepare('SELECT stok FROM bahan_baku WHERE id=? FOR UPDATE');
                $chk->execute([$id]);$row=$chk->fetch();$chk->closeCursor();
                if(!$row)throw new ApiError(404,'BAHAN_NOT_FOUND','Bahan tidak ditemukan');
                if((int)$row['stok']!==$expected)
                    throw new ApiError(409,'STOK_BERUBAH','Stok sudah berubah. Buka ulang form edit dan periksa stok terkini.');
                $q=$this->pdo->prepare('UPDATE bahan_baku SET kode_bahan=?,nama_bahan=?,kategori_id=?,satuan_id=?,stok=?,safety_stock=? WHERE id=?');
                $q->execute([...$params,$id]);
                $this->pdo->commit();
            }
        }catch(Throwable $ex){
            if($this->pdo->inTransaction())$this->pdo->rollBack();
            if($ex instanceof PDOException&&$ex->getCode()==='23000')throw new ApiError(409,'DATA_CONFLICT','Kode bahan sudah digunakan atau kategori/satuan tidak valid');
            throw $ex;
        }
        return ['data'=>['id'=>$id]];
    }
    public function outbound(array $x): array {
        $wo=trim((string)($x['no_wo']??''));$date=(string)($x['tanggal']??date('Y-m-d'));
        $dateObject=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
        if($wo===''||strlen($wo)>50||!$dateObject||$dateObject->format('Y-m-d')!==$date||!isset($x['items'])||!is_array($x['items'])||count($x['items'])===0)throw new ApiError(422,'INVALID_PENGELUARAN','Nomor WO, tanggal, dan item wajib diisi');
        $items=[];
        foreach($x['items'] as $item){
            $id=filter_var($item['bahan_baku_id']??null,FILTER_VALIDATE_INT);$qty=filter_var($item['qty']??null,FILTER_VALIDATE_INT);
            if(!$id||!$qty||$id<1||$qty<1)throw new ApiError(422,'INVALID_QTY','Bahan dan jumlah positif wajib diisi');
            $items[$id]=($items[$id]??0)+$qty;
        }
        ksort($items);
        $this->pdo->beginTransaction();
        try{
            $q=$this->pdo->prepare('SELECT id FROM pengeluaran WHERE no_wo=?');$q->execute([$wo]);
            if($q->fetch())throw new ApiError(409,'WO_DUPLICATE','Nomor Work Order sudah digunakan');
            $locked=[];
            $q=$this->pdo->prepare('SELECT id,kode_bahan,stok FROM bahan_baku WHERE id=? FOR UPDATE');
            foreach($items as $id=>$qty){
                $q->execute([$id]);$row=$q->fetch();$q->closeCursor();
                if(!$row)throw new ApiError(422,'BAHAN_NOT_FOUND','Bahan tidak ditemukan');
                if((int)$row['stok']<$qty)throw new ApiError(422,'STOK_TIDAK_CUKUP','Stok '.$row['kode_bahan'].' tersisa '.$row['stok']);
                $locked[$id]=(int)$row['stok'];
            }
            $q=$this->pdo->prepare('INSERT INTO pengeluaran(no_wo,tanggal,petugas,keterangan) VALUES (?,?,?,?)');
            $q->execute([$wo,$date,$_SESSION['petugas'],(string)($x['keterangan']??'')]);$tx=(int)$this->pdo->lastInsertId();
            $u=$this->pdo->prepare('UPDATE bahan_baku SET stok=? WHERE id=?');
            $v=$this->pdo->prepare('INSERT INTO detail_pengeluaran(pengeluaran_id,bahan_baku_id,qty,sisa_stok) VALUES (?,?,?,?)');
            foreach($items as $id=>$qty){$sisa=$locked[$id]-$qty;$u->execute([$sisa,$id]);$v->execute([$tx,$id,$qty,$sisa]);}
            $this->pdo->commit();
            return ['data'=>['id'=>$tx,'no_wo'=>$wo,'total_item'=>count($items),'created_at'=>date(DATE_ATOM)]];
        }catch(Throwable $ex){if($this->pdo->inTransaction())$this->pdo->rollBack();
            if($ex instanceof PDOException&&$ex->getCode()==='23000')throw new ApiError(409,'WO_DUPLICATE','Nomor Work Order sudah digunakan');
            throw $ex;
        }
    }
    public function detail(int $id): array {
        $q=$this->pdo->prepare('SELECT id,no_wo,tanggal,petugas,keterangan FROM pengeluaran WHERE id=?');$q->execute([$id]);$row=$q->fetch();
        if(!$row)throw new ApiError(404,'PENGELUARAN_NOT_FOUND','Transaksi tidak ditemukan');
        $q=$this->pdo->prepare('SELECT b.kode_bahan,b.nama_bahan,d.qty,s.nama_satuan satuan,d.sisa_stok FROM detail_pengeluaran d JOIN bahan_baku b ON b.id=d.bahan_baku_id JOIN satuan s ON s.id=b.satuan_id WHERE d.pengeluaran_id=?');$q->execute([$id]);
        $row['id']=(int)$row['id']; $row['items']=$q->fetchAll();
        foreach($row['items'] as &$it){$it['qty']=(int)$it['qty'];$it['sisa_stok']=(int)$it['sisa_stok'];}unset($it);
        return ['data'=>$row];
    }
    public function history(): array {
        $q=$this->pdo->query('SELECT p.id,p.no_wo,p.tanggal,p.petugas,COUNT(d.id) total_item FROM pengeluaran p LEFT JOIN detail_pengeluaran d ON p.id=d.pengeluaran_id GROUP BY p.id,p.no_wo,p.tanggal,p.petugas ORDER BY p.id DESC');
        return ['data'=>$q->fetchAll()];
    }
}
