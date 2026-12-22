<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
ini_set('session.use_strict_mode', '1');
session_name('JMCHATSESSID');
// Session cookie lives until the browser closes; the chat presence itself is removed on pagehide.
session_set_cookie_params(['lifetime'=>0,'httponly'=>true,'secure'=>isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>'/']);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
require_once __DIR__.'/database/chat-settings.php';
require_once __DIR__.'/database/chat-email.php';

const CHAT_AVATARS = ['saci','lobisomem','iara','curupira','caipora','mula-sem-cabeca','boitata','cuca','boto-cor-de-rosa','fantasma'];

function respond(array $data, int $status=200): never { http_response_code($status); echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function input(): array { $data=json_decode(file_get_contents('php://input')?:'',true); return is_array($data)?$data:$_POST; }
function logChatError(Throwable $error): void
{
    $entry = sprintf(
        "[%s] %s: %s in %s:%d\n",
        gmdate('c'), $error::class, $error->getMessage(), $error->getFile(), $error->getLine()
    );
    @file_put_contents(__DIR__ . '/chat-errors.log', $entry, FILE_APPEND | LOCK_EX);
}
function dbError(): never { respond(['ok'=>false,'error'=>'Sala temporariamente indisponível. Confira o arquivo chat-errors.log na raiz do site.'],503); }
function db(): PDO { require_once __DIR__.'/database/connect.php'; return databaseConnection(); }
function ensureRoom(PDO $pdo,string $room): void { $pdo->exec('DELETE FROM chat_kicks WHERE expires_at_utc<=UTC_TIMESTAMP()'); }
function enforceChatKick(PDO $pdo,string $room,string $user,?string $principalRole=null,?int $principalId=null): void {
    $q=$pdo->prepare('SELECT user_key,target_role,target_principal_id,target_nickname,actor_nickname,expires_at_utc FROM chat_kicks WHERE room_key=:room AND expires_at_utc>UTC_TIMESTAMP() AND (user_key=:user OR (:principal_id IS NOT NULL AND target_role=:principal_role AND target_principal_id=:principal_match)) LIMIT 1');
    $q->execute(['room'=>$room,'user'=>$user,'principal_id'=>$principalId,'principal_role'=>$principalRole,'principal_match'=>$principalId]);$kick=$q->fetch();
    if(!$kick)return;
    if(!hash_equals((string)$kick['user_key'],$user)){
        $copy=$pdo->prepare('INSERT INTO chat_kicks(room_key,user_key,target_role,target_principal_id,target_nickname,actor_nickname,expires_at_utc,created_at_utc) VALUES(:room,:user,:role,:principal,:target,:actor,:expires,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE expires_at_utc=VALUES(expires_at_utc)');
        $copy->execute(['room'=>$room,'user'=>$user,'role'=>$kick['target_role'],'principal'=>$kick['target_principal_id'],'target'=>$kick['target_nickname'],'actor'=>$kick['actor_nickname'],'expires'=>$kick['expires_at_utc']]);
    }
    $pdo->prepare('DELETE FROM chat_presence WHERE room_key=:room AND user_key=:user')->execute(['room'=>$room,'user'=>$user]);
    $minutes=max(1,(int)ceil((strtotime((string)$kick['expires_at_utc'].' UTC')-time())/60));
    respond(['ok'=>false,'kicked'=>true,'error'=>'Você foi expulso por '.(string)$kick['actor_nickname'].'. O bloqueio termina em até '.$minutes.' min.'],403);
}
function roleColor(string $role): string { return ['guest'=>'#73c886','member'=>'#83bbff','moderator'=>'#fff3d1','owner'=>'#efca67'][$role]??'#73c886'; }
function roleAvatar(string $role): string { return ['guest'=>'fantasma','member'=>'fantasma','moderator'=>'bruxa','owner'=>'rei-elfo'][$role]??'fantasma'; }
function randomChatAvatar(): string { return CHAT_AVATARS[random_int(0,count(CHAT_AVATARS)-1)]; }
function safeChatAvatar(string $avatar): ?string { return in_array($avatar,CHAT_AVATARS,true)?$avatar:null; }
function cleanChatName(string $name): string { return trim(preg_replace('/[\p{C}]/u','',$name)??''); }
function chatNameLength(string $name): int { $length=preg_match_all('/./us',$name); return $length===false?0:$length; }
function validAccountName(string $name): bool { return (bool)preg_match('/^[\p{L}\p{N}._-]{3,24}$/u',$name); }
function reservedChatName(PDO $pdo,string $name): bool {
    $q=$pdo->prepare('SELECT EXISTS(SELECT 1 FROM chat_accounts WHERE username=:account_name) OR EXISTS(SELECT 1 FROM chat_moderators WHERE username=:moderator_name) OR EXISTS(SELECT 1 FROM chat_owners WHERE username=:owner_name)');
    $q->execute(['account_name'=>$name,'moderator_name'=>$name,'owner_name'=>$name]);
    return (bool)$q->fetchColumn();
}
function activeNickname(PDO $pdo,string $room,string $name): bool {
    $q=$pdo->prepare('SELECT 1 FROM chat_presence WHERE room_key=:room AND nickname=:nickname LIMIT 1');
    $q->execute(['room'=>$room,'nickname'=>$name]);
    return (bool)$q->fetchColumn();
}
function randomGuestName(PDO $pdo,string $room): string {
    $q=$pdo->prepare('SELECT 1 FROM chat_presence WHERE room_key=:room AND nickname=:nickname LIMIT 1');
    $start=random_int(1000,9999);
    for($offset=0;$offset<9000;$offset++){
        $name='Visitante'.(1000+(($start-1000+$offset)%9000));
        if(reservedChatName($pdo,$name)) continue;
        $q->execute(['room'=>$room,'nickname'=>$name]);
        if(!$q->fetchColumn()) return $name;
    }
    return 'Visitante'.random_int(1000,9999);
}
function roomMessages(PDO $pdo,string $room,string $viewer): array {
    $q=$pdo->prepare("SELECT id,sender_key,recipient_key,nickname,sender_role,sender_avatar,message_type,message,created_at_utc FROM chat_messages WHERE room_key=:room AND state='visible' AND (recipient_key IS NULL OR sender_key=:sender_viewer OR recipient_key=:recipient_viewer) ORDER BY id ASC LIMIT 100");
    $q->execute(['room'=>$room,'sender_viewer'=>$viewer,'recipient_viewer'=>$viewer]);
    return array_map(static fn(array $r):array=>['id'=>(int)$r['id'],'nickname'=>$r['nickname'],'role'=>$r['sender_role']??'guest','avatar'=>$r['sender_avatar']?:roleAvatar((string)($r['sender_role']??'guest')),'color'=>roleColor((string)($r['sender_role']??'guest')),'message'=>$r['message'],'mine'=>hash_equals((string)$r['sender_key'],$viewer),'private'=>$r['recipient_key']!==null,'system'=>($r['message_type']??'chat')==='system','createdAt'=>str_replace(' ','T',$r['created_at_utc']).'Z'], $q->fetchAll());
}
function hasRecentKick(PDO $pdo,string $room,int $afterId): bool {
    $q=$pdo->prepare("SELECT 1 FROM chat_messages WHERE room_key=:room AND id>:after_id AND message_type='system' AND message LIKE '% expulsou %' LIMIT 1");
    $q->execute(['room'=>$room,'after_id'=>$afterId]);
    return (bool)$q->fetchColumn();
}
function occupants(PDO $pdo,string $room): array {
    $ttl=chatPresenceTtlSeconds();
    $q=$pdo->prepare("SELECT p.user_key,p.nickname,p.role,p.avatar,CASE WHEN pm.account_id IS NULL THEN 0 ELSE 1 END AS can_demote FROM chat_presence p LEFT JOIN chat_accounts a ON a.username=p.nickname AND a.active=1 LEFT JOIN chat_promoted_moderators pm ON pm.account_id=a.id WHERE p.room_key=:room AND p.last_seen_utc>=UTC_TIMESTAMP()-INTERVAL {$ttl} SECOND ORDER BY FIELD(p.role,'owner','moderator','member','guest'),p.nickname ASC");
    $q->execute(['room'=>$room]);
    return array_map(static fn(array $u):array=>['userKey'=>$u['user_key'],'nickname'=>$u['nickname'],'role'=>$u['role'],'avatar'=>$u['avatar'],'color'=>roleColor((string)$u['role']),'canDemote'=>(bool)$u['can_demote']],$q->fetchAll());
}
function ensurePromotedTable(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS chat_promoted_moderators (account_id BIGINT UNSIGNED NOT NULL PRIMARY KEY, granted_by BIGINT UNSIGNED NOT NULL, created_at_utc DATETIME NOT NULL, INDEX idx_chat_promoted_grantor(granted_by)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
function upsertOccupant(PDO $pdo,string $room,string $user,string $nickname,string $role,string $avatar): bool {
    $q=$pdo->prepare('INSERT INTO chat_presence(room_key,user_key,nickname,role,avatar,color,last_seen_utc) VALUES(:room,:user,:nickname,:role,:avatar,:color,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE nickname=VALUES(nickname),role=VALUES(role),avatar=VALUES(avatar),color=VALUES(color),last_seen_utc=UTC_TIMESTAMP()');
    $q->execute(['room'=>$room,'user'=>$user,'nickname'=>$nickname,'role'=>$role,'avatar'=>$avatar,'color'=>roleColor($role)]);
    return $q->rowCount()===1;
}
function loginWindow(): void {
    $now=time();
    if(empty($_SESSION['chat_login_window'])||$now-(int)$_SESSION['chat_login_window']>300){$_SESSION['chat_login_window']=$now;$_SESSION['chat_login_failures']=0;}
    if((int)($_SESSION['chat_login_failures']??0)>=5) respond(['ok'=>false,'error'=>'Muitas tentativas. Aguarde cinco minutos antes de tentar novamente.'],429);
}
function failedLogin(): never {
    $_SESSION['chat_login_failures']=(int)($_SESSION['chat_login_failures']??0)+1;
    respond(['ok'=>false,'error'=>'Nome ou senha inválidos.'],401);
}
function beginAuthenticatedSession(PDO $pdo,string $room,string $nickname,string $role,string $avatar,int $accountId=0,int $moderatorId=0,int $ownerId=0): string {
    $oldUser=hash('sha256',session_id());
    if(!session_regenerate_id(true)) respond(['ok'=>false,'error'=>'Não foi possível iniciar a sessão. Tente novamente.'],500);
    $user=hash('sha256',session_id());
    $q=$pdo->prepare('UPDATE chat_presence SET user_key=:new_user WHERE room_key=:room AND user_key=:old_user');
    $q->execute(['new_user'=>$user,'room'=>$room,'old_user'=>$oldUser]);
    $_SESSION['chat_account_id']=$accountId?:null;
    $_SESSION['chat_moderator_id']=$moderatorId?:null;
    $_SESSION['chat_owner_id']=$ownerId?:null;
    $_SESSION['chat_nickname']=$nickname;
    $_SESSION['chat_avatar']=$avatar;
    $_SESSION['chat_role']=$role;
    $_SESSION['chat_guest_avatar']=null;
    $_SESSION['chat_login_failures']=0;
    if(upsertOccupant($pdo,$room,$user,$nickname,$role,$avatar)) sendChatEntryNotice($nickname,$role);
    return $user;
}

$action=(string)($_GET['action']??'');
$inputData=input();
$room=hash('sha256','jantarmistico-sala-geral');
if($action==='bootstrap'){
    $pageToken=(string)($_SERVER['HTTP_X_CHAT_ROOM']??'');
    if($pageToken!=='') $_SESSION['chat_page_token']=$pageToken;
    $_SESSION['chat_room_key']=$room;
    if(empty($_SESSION['chat_csrf'])) $_SESSION['chat_csrf']=bin2hex(random_bytes(32));
    try {
        $pdo=db(); ensureRoom($pdo,$room); ensurePromotedTable($pdo);
        $user=hash('sha256',session_id());
        $principalRole=!empty($_SESSION['chat_moderator_id'])?'moderator':(!empty($_SESSION['chat_account_id'])?'member':null);
        $principalId=!empty($_SESSION['chat_moderator_id'])?(int)$_SESSION['chat_moderator_id']:(!empty($_SESSION['chat_account_id'])?(int)$_SESSION['chat_account_id']:null);
        enforceChatKick($pdo,$room,$user,$principalRole,$principalId);
        $wasAuthenticated=!empty($_SESSION['chat_account_id'])||!empty($_SESSION['chat_moderator_id'])||!empty($_SESSION['chat_owner_id']);
        $previousNickname=trim((string)($_SESSION['chat_nickname']??''));
        $guestAvatar=safeChatAvatar((string)($_SESSION['chat_guest_avatar']??''))??randomChatAvatar();
        if($wasAuthenticated){
            if($previousNickname!==''){
                $removePreviousNickname=$pdo->prepare('DELETE FROM chat_presence WHERE room_key=:room AND nickname=:nickname');
                $removePreviousNickname->execute(['room'=>$room,'nickname'=>$previousNickname]);
            }else{
                $pdo->prepare('DELETE FROM chat_presence WHERE room_key=:room AND user_key=:user')->execute(['room'=>$room,'user'=>$user]);
            }
        }
        unset($_SESSION['chat_account_id'],$_SESSION['chat_moderator_id'],$_SESSION['chat_owner_id'],$_SESSION['chat_nickname'],$_SESSION['chat_avatar'],$_SESSION['chat_role'],$_SESSION['chat_guest_avatar']);
        $pdo->prepare('DELETE FROM chat_messages WHERE room_key=:room')->execute(['room'=>$room]);
        $role='guest';$nickname=randomGuestName($pdo,$room);$avatar=$guestAvatar;
        $_SESSION['chat_nickname']=$nickname;$_SESSION['chat_avatar']=$avatar;$_SESSION['chat_role']=$role;$_SESSION['chat_guest_avatar']=$role==='guest'?$avatar:null;
        if(upsertOccupant($pdo,$room,$user,$nickname,$role,$avatar)) sendChatEntryNotice($nickname,$role);
        respond(['ok'=>true,'csrf'=>$_SESSION['chat_csrf'],'nickname'=>$nickname,'role'=>$role,'avatar'=>$avatar,'authenticated'=>false,'messages'=>roomMessages($pdo,$room,$user),'users'=>occupants($pdo,$room)]);
    } catch(Throwable $e){logChatError($e);dbError();}
}
$data=$inputData;$csrf=(string)($data['csrf']??'');
if(empty($_SESSION['chat_csrf'])||!hash_equals((string)$_SESSION['chat_csrf'],$csrf)) respond(['ok'=>false,'error'=>'Sua sessão expirou. Atualize a página e tente novamente.'],403);
if(empty($_SESSION['chat_room_key'])||!hash_equals((string)$_SESSION['chat_room_key'],$room)) respond(['ok'=>false,'error'=>'Atualize a página para entrar na sala.'],401);
$room=(string)$_SESSION['chat_room_key'];$user=hash('sha256',session_id());
try {
    $pdo=db();ensureRoom($pdo,$room); ensurePromotedTable($pdo);
    $principalRole=!empty($_SESSION['chat_moderator_id'])?'moderator':(!empty($_SESSION['chat_account_id'])?'member':null);
    $principalId=!empty($_SESSION['chat_moderator_id'])?(int)$_SESSION['chat_moderator_id']:(!empty($_SESSION['chat_account_id'])?(int)$_SESSION['chat_account_id']:null);
    enforceChatKick($pdo,$room,$user,$principalRole,$principalId);
    $pdo->prepare('UPDATE chat_presence SET last_seen_utc=UTC_TIMESTAMP() WHERE room_key=:room AND user_key=:user')->execute(['room'=>$room,'user'=>$user]);
    if($action==='join'){
        $nickname=cleanChatName((string)($data['nickname']??''));$password=(string)($data['password']??'');$selected=trim((string)($data['avatar']??''));
        $avatar=$selected===''?null:safeChatAvatar($selected);
        if($selected!==''&&$avatar===null) respond(['ok'=>false,'error'=>'Escolha um dos rostos disponíveis.'],422);
        if($password!==''){
            loginWindow();
            if(!validAccountName($nickname)||chatNameLength($password)>128) failedLogin();
            $ownerQuery=$pdo->prepare('SELECT id,username,password_hash FROM chat_owners WHERE username=:username AND active=1');$ownerQuery->execute(['username'=>$nickname]);$owner=$ownerQuery->fetch();
            if($owner){
                if(!password_verify($password,(string)$owner['password_hash']))failedLogin();
                $nickname=(string)$owner['username'];$role='owner';$avatar=roleAvatar($role);
                $user=beginAuthenticatedSession($pdo,$room,$nickname,$role,$avatar,0,0,(int)$owner['id']);
                respond(['ok'=>true,'nickname'=>$nickname,'role'=>$role,'avatar'=>$avatar,'color'=>roleColor($role),'authenticated'=>true]);
            }
            $modQuery=$pdo->prepare('SELECT id,username,password_hash FROM chat_moderators WHERE username=:username AND active=1');$modQuery->execute(['username'=>$nickname]);$mod=$modQuery->fetch();
            if($mod){
                if(!password_verify($password,(string)$mod['password_hash']))failedLogin();
                enforceChatKick($pdo,$room,$user,'moderator',(int)$mod['id']);
                $nickname=(string)$mod['username'];$role='moderator';$avatar=roleAvatar($role);
                $user=beginAuthenticatedSession($pdo,$room,$nickname,$role,$avatar,0,(int)$mod['id']);
                respond(['ok'=>true,'nickname'=>$nickname,'role'=>$role,'avatar'=>$avatar,'color'=>roleColor($role),'authenticated'=>true]);
            }
            $accountQuery=$pdo->prepare('SELECT a.id,a.username,a.password_hash,a.avatar,pm.account_id AS promoted_id FROM chat_accounts a LEFT JOIN chat_promoted_moderators pm ON pm.account_id=a.id WHERE a.username=:username AND a.active=1');$accountQuery->execute(['username'=>$nickname]);$member=$accountQuery->fetch();
            if(!$member||!password_verify($password,(string)$member['password_hash'])) failedLogin();
            enforceChatKick($pdo,$room,$user,'member',(int)$member['id']);
            $nickname=(string)$member['username'];$role=$member['promoted_id']!==null?'moderator':'member';$avatar=$role==='moderator'?roleAvatar($role):($avatar??safeChatAvatar((string)$member['avatar'])??randomChatAvatar());
            if($selected!=='')$pdo->prepare('UPDATE chat_accounts SET avatar=:avatar WHERE id=:id')->execute(['avatar'=>$avatar,'id'=>$member['id']]);
        unset($_SESSION['chat_moderator_id']);
            $user=beginAuthenticatedSession($pdo,$room,$nickname,$role,$avatar,(int)$member['id'],0);
            respond(['ok'=>true,'nickname'=>$nickname,'role'=>$role,'avatar'=>$avatar,'color'=>roleColor($role),'authenticated'=>true]);
        }
        if($nickname==='')$nickname=randomGuestName($pdo,$room);
        $length=chatNameLength($nickname);
        if($length<2||$length>24)respond(['ok'=>false,'error'=>'Use um nome de 2 a 24 caracteres.'],422);
        if(reservedChatName($pdo,$nickname))respond(['ok'=>false,'error'=>'Esse nome está reservado. Entre com a senha da conta para usá-lo.'],409);
        unset($_SESSION['chat_account_id'],$_SESSION['chat_moderator_id'],$_SESSION['chat_owner_id'],$_SESSION['chat_nickname'],$_SESSION['chat_role'],$_SESSION['chat_avatar']);
        $role='guest';$avatar=$avatar??randomChatAvatar();$_SESSION['chat_guest_avatar']=$avatar;$_SESSION['chat_nickname']=$nickname;$_SESSION['chat_role']=$role;$_SESSION['chat_avatar']=$avatar;
        if(upsertOccupant($pdo,$room,$user,$nickname,$role,$avatar)) sendChatEntryNotice($nickname,$role);
        respond(['ok'=>true,'nickname'=>$nickname,'role'=>$role,'avatar'=>$avatar,'color'=>roleColor($role),'authenticated'=>false]);
    }
    if($action==='register'){
        $nickname=cleanChatName((string)($data['nickname']??''));$password=(string)($data['password']??'');$confirm=(string)($data['password_confirm']??'');$selected=trim((string)($data['avatar']??''));
        $avatar=$selected===''?randomChatAvatar():safeChatAvatar($selected);
        if(!validAccountName($nickname))respond(['ok'=>false,'error'=>'O nome deve ter de 3 a 24 caracteres: letras, números, ponto, hífen ou sublinhado.'],422);
        $passwordLength=chatNameLength($password);
        if($passwordLength<8||$passwordLength>128)respond(['ok'=>false,'error'=>'A senha deve ter entre 8 e 128 caracteres.'],422);
        if(!hash_equals($password,$confirm))respond(['ok'=>false,'error'=>'As senhas não coincidem.'],422);
        if($avatar===null)respond(['ok'=>false,'error'=>'Escolha um dos rostos disponíveis.'],422);
        if(reservedChatName($pdo,$nickname))respond(['ok'=>false,'error'=>'Esse nome já está reservado. Escolha outro.'],409);
        if(activeNickname($pdo,$room,$nickname))respond(['ok'=>false,'error'=>'Esse nome está sendo usado na sala agora. Tente novamente quando estiver livre.'],409);
        try{
            $insert=$pdo->prepare('INSERT INTO chat_accounts(username,password_hash,avatar,active,created_at_utc) VALUES(:username,:hash,:avatar,1,UTC_TIMESTAMP())');
            $insert->execute(['username'=>$nickname,'hash'=>password_hash($password,PASSWORD_DEFAULT),'avatar'=>$avatar]);
        }catch(PDOException $e){if((string)$e->getCode()==='23000')respond(['ok'=>false,'error'=>'Esse nome já está reservado. Escolha outro.'],409);throw $e;}
        $role='member';$accountId=(int)$pdo->lastInsertId();
        $member=$pdo->prepare('SELECT username FROM chat_accounts WHERE id=:id');$member->execute(['id'=>$accountId]);$nickname=(string)$member->fetchColumn();
        $user=beginAuthenticatedSession($pdo,$room,$nickname,$role,$avatar,$accountId,0);
        respond(['ok'=>true,'nickname'=>$nickname,'role'=>$role,'avatar'=>$avatar,'color'=>roleColor($role),'authenticated'=>true]);
    }
    if($action==='poll'){
        $present=$pdo->prepare('SELECT role FROM chat_presence WHERE room_key=:room AND user_key=:user LIMIT 1');$present->execute(['room'=>$room,'user'=>$user]);$presentRole=$present->fetchColumn();
        $messages=roomMessages($pdo,$room,$user);
        respond(['ok'=>true,'present'=>$presentRole!==false,'role'=>$presentRole===false?'guest':$presentRole,'messages'=>$messages,'latestMessageId'=>$messages?(int)end($messages)['id']:0,'kickEvent'=>hasRecentKick($pdo,$room,(int)($data['afterId']??0)),'users'=>occupants($pdo,$room)]);
    }
    if($action==='leave'&&($data['roomToken']??'')!=='signout'){
        $leaveToken=(string)($data['roomToken']??'');
        if($leaveToken===''||!hash_equals((string)($_SESSION['chat_page_token']??''),$leaveToken)) respond(['ok'=>true]);
        $pdo->prepare('DELETE FROM chat_presence WHERE room_key=:room AND user_key=:user')->execute(['room'=>$room,'user'=>$user]);
        respond(['ok'=>true]);
    }
    if($action==='leave'){
        $pdo->prepare('DELETE FROM chat_presence WHERE room_key=:room AND user_key=:user')->execute(['room'=>$room,'user'=>$user]);
        if((string)($data['roomToken']??'')==='signout'){
            $pdo->prepare('DELETE FROM chat_messages WHERE room_key=:room')->execute(['room'=>$room]);
            $pdo->prepare('DELETE FROM chat_reports WHERE room_key=:room')->execute(['room'=>$room]);
            unset($_SESSION['chat_nickname'],$_SESSION['chat_avatar'],$_SESSION['chat_role'],$_SESSION['chat_guest_avatar'],$_SESSION['chat_account_id'],$_SESSION['chat_moderator_id'],$_SESSION['chat_owner_id']);
        }
        respond(['ok'=>true]);
    }
    if($action==='kick'){
        $actorQuery=$pdo->prepare('SELECT nickname,role,avatar FROM chat_presence WHERE room_key=:room AND user_key=:user');
        $actorQuery->execute(['room'=>$room,'user'=>$user]);$actor=$actorQuery->fetch();
        if(!$actor||!in_array($actor['role'],['owner','moderator'],true))respond(['ok'=>false,'error'=>'Somente dono e moderador podem expulsar usuários.'],403);
        $targetKey=(string)($data['targetKey']??'');
        if(!preg_match('/^[a-f0-9]{64}$/',$targetKey)||hash_equals($targetKey,$user))respond(['ok'=>false,'error'=>'Selecione um usuário válido.'],422);
        $targetQuery=$pdo->prepare('SELECT user_key,nickname,role FROM chat_presence WHERE room_key=:room AND user_key=:target');
        $targetQuery->execute(['room'=>$room,'target'=>$targetKey]);$target=$targetQuery->fetch();
        if(!$target)respond(['ok'=>false,'error'=>'Esse usuário não está mais na sala.'],404);
        if($target['role']==='owner')respond(['ok'=>false,'error'=>'O dono da sala não pode ser expulso.'],403);
        $principalId=null;
        if($target['role']==='member'){
            $principalQuery=$pdo->prepare('SELECT id FROM chat_accounts WHERE username=:username AND active=1');$principalQuery->execute(['username'=>$target['nickname']]);$principalId=$principalQuery->fetchColumn();
        }elseif($target['role']==='moderator'){
            $principalQuery=$pdo->prepare('SELECT id FROM chat_moderators WHERE username=:username AND active=1');$principalQuery->execute(['username'=>$target['nickname']]);$principalId=$principalQuery->fetchColumn();
        }
        $kickInsert=$pdo->prepare('INSERT INTO chat_kicks(room_key,user_key,target_role,target_principal_id,target_nickname,actor_nickname,expires_at_utc,created_at_utc) VALUES(:room,:target,:role,:principal,:target_name,:actor,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 5 MINUTE),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE target_role=VALUES(target_role),target_principal_id=VALUES(target_principal_id),target_nickname=VALUES(target_nickname),actor_nickname=VALUES(actor_nickname),expires_at_utc=VALUES(expires_at_utc),created_at_utc=UTC_TIMESTAMP()');
        $kickInsert->execute(['room'=>$room,'target'=>$targetKey,'role'=>$target['role'],'principal'=>$principalId?:null,'target_name'=>$target['nickname'],'actor'=>$actor['nickname']]);
        $pdo->prepare('DELETE FROM chat_presence WHERE room_key=:room AND user_key=:target')->execute(['room'=>$room,'target'=>$targetKey]);
        $notice=(string)$actor['nickname'].' expulsou '.(string)$target['nickname'].' da sala';
        $ins=$pdo->prepare("INSERT INTO chat_messages(room_key,sender_key,nickname,sender_role,sender_avatar,message_type,message,state,created_at_utc) VALUES(:room,:user,:nickname,:role,:avatar,'system',:message,'visible',UTC_TIMESTAMP())");
        $ins->execute(['room'=>$room,'user'=>$user,'nickname'=>$actor['nickname'],'role'=>$actor['role'],'avatar'=>$actor['avatar'],'message'=>$notice]);
        $id=(int)$pdo->lastInsertId();
        respond(['ok'=>true,'message'=>['id'=>$id,'nickname'=>$actor['nickname'],'role'=>$actor['role'],'avatar'=>$actor['avatar'],'color'=>roleColor((string)$actor['role']),'message'=>$notice,'mine'=>false,'private'=>false,'system'=>true,'createdAt'=>gmdate('Y-m-d\TH:i:s\Z')]]);
    }
    if($action==='promote'){
        $actorQuery=$pdo->prepare('SELECT nickname,role FROM chat_presence WHERE room_key=:room AND user_key=:user');$actorQuery->execute(['room'=>$room,'user'=>$user]);$actor=$actorQuery->fetch();
        if(!$actor||$actor['role']!=='owner'||empty($_SESSION['chat_owner_id']))respond(['ok'=>false,'error'=>'Somente o dono da sala pode promover membros.'],403);
        $targetKey=(string)($data['targetKey']??'');
        if(!preg_match('/^[a-f0-9]{64}$/',$targetKey)||hash_equals($targetKey,$user))respond(['ok'=>false,'error'=>'Selecione um membro válido.'],422);
        $targetQuery=$pdo->prepare('SELECT user_key,nickname,role FROM chat_presence WHERE room_key=:room AND user_key=:target');$targetQuery->execute(['room'=>$room,'target'=>$targetKey]);$target=$targetQuery->fetch();
        if(!$target||$target['role']!=='member')respond(['ok'=>false,'error'=>'Apenas membros logados podem ser promovidos.'],422);
        $accountQuery=$pdo->prepare('SELECT id FROM chat_accounts WHERE username=:username AND active=1');$accountQuery->execute(['username'=>$target['nickname']]);$accountId=(int)$accountQuery->fetchColumn();
        if(!$accountId)respond(['ok'=>false,'error'=>'Não foi encontrada uma conta ativa para esse membro.'],422);
        $grant=$pdo->prepare('INSERT IGNORE INTO chat_promoted_moderators(account_id,granted_by,created_at_utc) VALUES(:account,:owner,UTC_TIMESTAMP())');$grant->execute(['account'=>$accountId,'owner'=>(int)$_SESSION['chat_owner_id']]);
        $pdo->prepare("UPDATE chat_presence SET role='moderator',avatar=:avatar,color=:color WHERE room_key=:room AND nickname=:nickname AND role='member'")->execute(['avatar'=>roleAvatar('moderator'),'color'=>roleColor('moderator'),'room'=>$room,'nickname'=>$target['nickname']]);
        $notice=(string)$target['nickname'].' foi promovido a moderador por '.(string)$actor['nickname'];
        $ins=$pdo->prepare("INSERT INTO chat_messages(room_key,sender_key,nickname,sender_role,sender_avatar,message_type,message,state,created_at_utc) VALUES(:room,:user,:nickname,'owner',:avatar,'system',:message,'visible',UTC_TIMESTAMP())");$ins->execute(['room'=>$room,'user'=>$user,'nickname'=>$actor['nickname'],'avatar'=>roleAvatar('owner'),'message'=>$notice]);
        respond(['ok'=>true,'message'=>$notice]);
    }
    if($action==='demote'){
        $actorQuery=$pdo->prepare('SELECT nickname,role FROM chat_presence WHERE room_key=:room AND user_key=:user');$actorQuery->execute(['room'=>$room,'user'=>$user]);$actor=$actorQuery->fetch();
        if(!$actor||$actor['role']!=='owner'||empty($_SESSION['chat_owner_id']))respond(['ok'=>false,'error'=>'Somente o dono da sala pode remover a moderação.'],403);
        $targetKey=(string)($data['targetKey']??'');
        if(!preg_match('/^[a-f0-9]{64}$/',$targetKey)||hash_equals($targetKey,$user))respond(['ok'=>false,'error'=>'Selecione um moderador válido.'],422);
        $targetQuery=$pdo->prepare('SELECT user_key,nickname,role FROM chat_presence WHERE room_key=:room AND user_key=:target');$targetQuery->execute(['room'=>$room,'target'=>$targetKey]);$target=$targetQuery->fetch();
        if(!$target||$target['role']!=='moderator')respond(['ok'=>false,'error'=>'Esse usuário não é moderador.'],422);
        $accountQuery=$pdo->prepare('SELECT a.id,a.username,a.avatar FROM chat_accounts a INNER JOIN chat_promoted_moderators pm ON pm.account_id=a.id WHERE a.username=:username AND a.active=1 LIMIT 1');$accountQuery->execute(['username'=>$target['nickname']]);$account=$accountQuery->fetch();
        if(!$account)respond(['ok'=>false,'error'=>'Apenas membros promovidos pelo dono podem voltar a ser usuários comuns.'],422);
        $revoke=$pdo->prepare('DELETE FROM chat_promoted_moderators WHERE account_id=:account');$revoke->execute(['account'=>$account['id']]);
        $avatar=safeChatAvatar((string)($account['avatar']??''))??randomChatAvatar();
        $update=$pdo->prepare("UPDATE chat_presence SET role='member',avatar=:avatar,color=:color WHERE room_key=:room AND nickname=:nickname AND role='moderator'");
        $update->execute(['avatar'=>$avatar,'color'=>roleColor('member'),'room'=>$room,'nickname'=>$target['nickname']]);
        $notice=(string)$actor['nickname'].' removeu a moderação de '.(string)$target['nickname'];
        $ins=$pdo->prepare("INSERT INTO chat_messages(room_key,sender_key,nickname,sender_role,sender_avatar,message_type,message,state,created_at_utc) VALUES(:room,:user,:nickname,'owner',:avatar,'system',:message,'visible',UTC_TIMESTAMP())");
        $ins->execute(['room'=>$room,'user'=>$user,'nickname'=>$actor['nickname'],'avatar'=>roleAvatar('owner'),'message'=>$notice]);
        respond(['ok'=>true,'message'=>$notice]);
    }
    if($action==='send'){
        $q=$pdo->prepare('SELECT nickname,role,avatar FROM chat_presence WHERE room_key=:room AND user_key=:user');$q->execute(['room'=>$room,'user'=>$user]);$person=$q->fetch();
        if(!$person)respond(['ok'=>false,'error'=>'Você saiu da sala. Atualize a página para voltar.'],401);
        $message=trim((string)($data['message']??''));$message=preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u','',$message)??'';$length=chatNameLength($message);
        if($length<1||$length>500)respond(['ok'=>false,'error'=>'A mensagem deve ter entre 1 e 500 caracteres.'],422);
        $privateToKey=trim((string)($data['privateToKey']??''));$recipient=null;
        if($privateToKey!==''){
            if(!preg_match('/^[a-f0-9]{64}$/',$privateToKey))respond(['ok'=>false,'error'=>'Destinatário inválido.'],422);
            $recipientQuery=$pdo->prepare('SELECT user_key,nickname FROM chat_presence WHERE room_key=:room AND user_key=:target');
            $recipientQuery->execute(['room'=>$room,'target'=>$privateToKey]);$recipient=$recipientQuery->fetch();
            if(!$recipient)respond(['ok'=>false,'error'=>'Esse usuário não está mais na sala.'],404);
            if(hash_equals((string)$recipient['user_key'],$user))respond(['ok'=>false,'error'=>'Escolha outro usuário para a conversa privada.'],422);
        }
        $rate=$pdo->prepare('SELECT COUNT(*) FROM chat_messages WHERE room_key=:room AND sender_key=:user AND created_at_utc >= UTC_TIMESTAMP() - INTERVAL 1 MINUTE');$rate->execute(['room'=>$room,'user'=>$user]);
        if((int)$rate->fetchColumn()>=12)respond(['ok'=>false,'error'=>'Aguarde um minuto antes de enviar mais mensagens.'],429);
        $ins=$pdo->prepare("INSERT INTO chat_messages(room_key,sender_key,recipient_key,nickname,sender_role,sender_avatar,message_type,message,state,created_at_utc) VALUES(:room,:user,:recipient,:nickname,:role,:avatar,'chat',:message,'visible',UTC_TIMESTAMP())");
        $ins->execute(['room'=>$room,'user'=>$user,'recipient'=>$recipient['user_key']??null,'nickname'=>$person['nickname'],'role'=>$person['role'],'avatar'=>$person['avatar'],'message'=>$message]);
        $id=(int)$pdo->lastInsertId();
        respond(['ok'=>true,'message'=>['id'=>$id,'nickname'=>$person['nickname'],'role'=>$person['role'],'avatar'=>$person['avatar'],'color'=>roleColor((string)$person['role']),'message'=>$message,'mine'=>true,'private'=>$recipient!==null,'system'=>false,'createdAt'=>gmdate('Y-m-d\TH:i:s\Z')]]);
    }
}catch(Throwable $e){
    logChatError($e);
    dbError();
}
respond(['ok'=>false,'error'=>'Ação inválida.'],404);
