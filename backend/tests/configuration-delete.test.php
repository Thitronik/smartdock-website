<?php
declare(strict_types=1);
require __DIR__.'/../private/app.php';
class DeletionTestDb extends PDO {
    public function __construct(){parent::__construct('sqlite::memory:');$this->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);$this->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);$this->exec('PRAGMA foreign_keys=ON');}
    public function prepare(string $query,array $options=[]):PDOStatement|false{return parent::prepare(preg_replace('/ FOR UPDATE$/','',$query),$options);}
}
function check(bool $ok):void{if(!$ok)throw new RuntimeException('Configuration deletion regression failed.');}
function fixture():PDO{
 $db=new DeletionTestDb();
 $db->exec('CREATE TABLE sd_configuration_requests(id INTEGER PRIMARY KEY,public_reference TEXT NOT NULL); CREATE TABLE sd_mail_outbox(id INTEGER PRIMARY KEY,configuration_request_id INTEGER REFERENCES sd_configuration_requests(id) ON DELETE SET NULL,status TEXT,payload_encrypted TEXT,payload_json TEXT,locked_at TEXT,locked_by TEXT); CREATE TABLE sd_admin_audit_events(actor_user_id INTEGER,action TEXT,target_type TEXT,target_id INTEGER,details_json TEXT)');
 $db->exec("INSERT INTO sd_configuration_requests VALUES(1,'SD-1111-1111'),(2,'SD-2222-2222'),(3,'SD-3333-3333'); INSERT INTO sd_mail_outbox VALUES(1,1,'queued','secret','{}',NULL,NULL),(2,1,'sent',NULL,NULL,NULL,NULL),(3,2,'failed','secret','{}',NULL,NULL),(4,3,'queued','keep','{}',NULL,NULL)");return $db;
}
$db=fixture();check(Smartdock\delete_configuration_requests($db,7,[['id'=>1,'reference'=>'SD-1111-1111'],['id'=>2,'reference'=>'SD-2222-2222']])===2);
check($db->query('SELECT id FROM sd_configuration_requests')->fetchColumn()===3);
$rows=$db->query('SELECT * FROM sd_mail_outbox ORDER BY id')->fetchAll();
check($rows[0]['status']==='cancelled'&&$rows[0]['payload_encrypted']===null&&$rows[0]['configuration_request_id']===null);
check($rows[1]['status']==='sent'&&$rows[1]['configuration_request_id']===null);
check($rows[2]['status']==='cancelled'&&$rows[2]['payload_json']===null);
check($rows[3]['status']==='queued'&&$rows[3]['payload_encrypted']==='keep'&&$rows[3]['configuration_request_id']===3);
check((int)$db->query('SELECT COUNT(*) FROM sd_admin_audit_events')->fetchColumn()===2);
foreach([[['id'=>1,'reference'=>'SD-9999-9999']],[['id'=>1,'reference'=>'SD-1111-1111'],['id'=>99,'reference'=>'SD-9999-9999']]] as $selection){
 $db=fixture();try{Smartdock\delete_configuration_requests($db,7,$selection);throw new RuntimeException('Stale selection accepted.');}catch(DomainException){}
 check((int)$db->query('SELECT COUNT(*) FROM sd_configuration_requests')->fetchColumn()===3);check((int)$db->query('SELECT COUNT(*) FROM sd_admin_audit_events')->fetchColumn()===0);
}
$db=fixture();$db->exec("UPDATE sd_mail_outbox SET status='processing' WHERE id=3");try{Smartdock\delete_configuration_requests($db,7,[['id'=>1,'reference'=>'SD-1111-1111'],['id'=>2,'reference'=>'SD-2222-2222']]);throw new RuntimeException('Processing mail accepted.');}catch(DomainException){}
check((int)$db->query('SELECT COUNT(*) FROM sd_configuration_requests')->fetchColumn()===3);check($db->query('SELECT status FROM sd_mail_outbox WHERE id=1')->fetchColumn()==='queued');
foreach([null,[],[['id'=>1,'reference'=>'SD-1111-1111'],['id'=>1,'reference'=>'SD-1111-1111']],[['id'=>0,'reference'=>'SD-1111-1111']],[['id'=>1,'reference'=>[]]],array_fill(0,101,['id'=>1,'reference'=>'SD-1111-1111'])] as $selection){try{Smartdock\delete_configuration_requests($db,7,$selection);throw new RuntimeException('Invalid selection accepted.');}catch(InvalidArgumentException){}}
echo "Configuration deletion scope, stale selection, queued-mail cancellation, unrelated data and rollback checks passed.\n";
