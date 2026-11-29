<?php
header('Content-Type: application/json');
header('Cache-Control: no-store');
try {
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method,['GET','POST'])) { http_response_code(405); header('Allow: GET, POST'); throw new InvalidArgumentException('GET or POST required'); }
    if ($method === 'POST' && (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest' || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site')) { http_response_code(403); throw new InvalidArgumentException('Same-origin request required'); }
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/ManagedBusiness.php';
    $model = new ManagedBusiness($config);
    if ($method === 'GET') {
        if (isset($_GET['id'])) {
            $id = (string)$_GET['id'];
            if (!preg_match('/^[1-9][0-9]*$/D', $id)) throw new InvalidArgumentException('Invalid business ID');
            if (isset($_GET['memberships'])) {
                $result=(new ManagedBusinessMemberships($model))->load($id);
                echo json_encode(['success'=>true]+$result,JSON_THROW_ON_ERROR);exit;
            }
            if (isset($_GET['managed_contacts'])) {
                require_once __DIR__.'/../../models/ManagedBusinessPeople.php';
                $contacts=(new ManagedBusinessPeople($model))->load($id);
                echo json_encode(['success'=>true,'contacts'=>$contacts],JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);exit;
            }
            if (isset($_GET['contacts'])) {
                require_once __DIR__.'/../../models/ManagedBusinessContacts.php';
                $result=(new ManagedBusinessContacts($model))->load($id,(int)($_GET['page'] ?? 1));
                unset($result['targets']);
                echo json_encode(['success'=>true]+$result,JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);exit;
            }
            $business = $model->details($id);
            if (!$business) {
                http_response_code(404);
                throw new InvalidArgumentException('Business not found');
            }
            echo json_encode(['success'=>true,'business'=>$business],JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        }
        $search = trim((string)($_GET['search'] ?? ''));
        $pattern = '%' . strtr($search,['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
        $where = "archived_at IS NULL AND deleted_at IS NULL AND (name LIKE ? ESCAPE '!' OR street_address LIKE ? ESCAPE '!')";
        $total = (int)$model->query("SELECT COUNT(*) n FROM managed_businesses WHERE $where",[$pattern,$pattern])->get_result()->fetch_assoc()['n'];
        $page = max(1,min(max(1,(int)ceil($total/25)),(int)($_GET['page'] ?? 1)));
        $offset = ($page-1)*25;
        $today=ManagedBusinessMemberships::today();$membership=ManagedBusinessMemberships::currentExpression();
        $rows = $model->query("SELECT *, ST_Y(geocode) latitude, ST_X(geocode) longitude, $membership is_member FROM managed_businesses WHERE $where ORDER BY name,id LIMIT 25 OFFSET $offset",[$today,$today,$pattern,$pattern])->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$row) unset($row['geocode']);
        unset($row);
        echo json_encode(['success'=>true,'businesses'=>$rows,'total'=>$total,'page'=>$page],JSON_THROW_ON_ERROR);
    } else {
        $input = json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);
        if (in_array($input['action'] ?? '',['lookup','rescan'],true)) {
            if ($input['action']==='rescan') {
                $id=$input['id'] ?? '';
                if (!is_scalar($id)||!preg_match('/^[1-9][0-9]*$/D',(string)$id)) throw new InvalidArgumentException('Invalid business ID');
                require_once __DIR__ . '/../../models/ManagedBusinessRescan.php';
                $result=(new ManagedBusinessRescan($model))->scan((string)$id,$config);
            } else {
                $name = trim((string)($input['name'] ?? '')); $address = trim((string)($input['address'] ?? ''));
                if (mb_strlen($name)<2 || !$address || mb_strlen($name)>255 || mb_strlen($address)>1000) throw new InvalidArgumentException('Enter a name (at least 2 characters) and address');
                $result = $model->lookup($name,$address,$config);
            }
            $_SESSION['managed_candidates'] = array_filter($_SESSION['managed_candidates'] ?? [],function($c){return $c['expires']>=time();});
            foreach ($result['matches'] as &$candidate) {
                $token = bin2hex(random_bytes(16));
                $candidate['token'] = $token;
                $_SESSION['managed_candidates'][$token] = $candidate + ['expires'=>time()+1800];
            }
            unset($candidate);
            $_SESSION['managed_candidates'] = array_slice($_SESSION['managed_candidates'],-200,null,true);
            echo json_encode(['success'=>true]+$result,JSON_THROW_ON_ERROR);
        } elseif (in_array($input['action'] ?? '',['save_membership','delete_membership'],true)) {
            $id=$input['id'] ?? '';$periodId=$input['membership_id'] ?? null;
            if (!is_scalar($id)||!preg_match('/^[1-9][0-9]*$/D',(string)$id)) throw new InvalidArgumentException('Invalid business ID');
            if ($periodId!==null && (!is_scalar($periodId)||!preg_match('/^[1-9][0-9]*$/D',(string)$periodId))) throw new InvalidArgumentException('Invalid membership period ID');
            $memberships=new ManagedBusinessMemberships($model);
            if ($input['action']==='delete_membership') {
                if ($periodId===null) throw new InvalidArgumentException('Membership period ID required');
                $memberships->delete((string)$id,(string)$periodId,$input['revision'] ?? null);
            } else $periodId=$memberships->save((string)$id,$periodId,$input['period'] ?? null);
            echo json_encode(['success'=>true,'membership_id'=>$periodId],JSON_THROW_ON_ERROR);
        } elseif (in_array($input['action'] ?? '',['save_contact','delete_contact'],true)) {
            $id=$input['id'] ?? '';$contactId=$input['contact_id'] ?? null;
            if (!is_scalar($id)||!preg_match('/^[1-9][0-9]*$/D',(string)$id)) throw new InvalidArgumentException('Invalid business ID');
            if ($contactId!==null && (!is_scalar($contactId)||!preg_match('/^[1-9][0-9]*$/D',(string)$contactId))) throw new InvalidArgumentException('Invalid contact ID');
            require_once __DIR__.'/../../models/ManagedBusinessPeople.php';
            $people=new ManagedBusinessPeople($model);
            if ($input['action']==='delete_contact') {
                if ($contactId===null) throw new InvalidArgumentException('Contact ID required');
                $people->delete((string)$id,(string)$contactId,$input['revision'] ?? null);
            } else $contactId=$people->save((string)$id,$contactId,$input['contact'] ?? null);
            echo json_encode(['success'=>true,'contact_id'=>$contactId],JSON_THROW_ON_ERROR);
        } elseif (($input['action'] ?? '') === 'search_contacts') {
            $id=$input['id'] ?? '';
            if (!is_scalar($id)||!preg_match('/^[1-9][0-9]*$/D',(string)$id)) throw new InvalidArgumentException('Invalid business ID');
            require_once __DIR__.'/../../models/ManagedBusinessContacts.php';
            // Release the session while the provider request is in flight.
            session_write_close();
            $result=(new ManagedBusinessContacts($model))->search((string)$id,(int)($input['page'] ?? 1),$config);
            echo json_encode(['success'=>true]+$result,JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        } elseif (($input['action'] ?? '') === 'apply_rescan') {
            $id=$input['id'] ?? '';
            if (!is_scalar($id)||!preg_match('/^[1-9][0-9]*$/D',(string)$id)) throw new InvalidArgumentException('Invalid business ID');
            require_once __DIR__ . '/../../models/ManagedBusinessRescan.php';
            $changed=(new ManagedBusinessRescan($model))->apply((string)$id,$input['selections'] ?? [],$_SESSION['managed_candidates'] ?? []);
            echo json_encode(['success'=>true,'id'=>(string)$id,'changed_fields'=>$changed],JSON_THROW_ON_ERROR);
        } elseif (($input['action'] ?? '') === 'update') {
            $id=$input['id'] ?? '';
            if (!is_scalar($id) || !preg_match('/^[1-9][0-9]*$/D',(string)$id)) throw new InvalidArgumentException('Invalid business ID');
            $changed=$model->update((string)$id,$input['fields'] ?? null,$input['baseline'] ?? null);
            echo json_encode(['success'=>true,'id'=>(string)$id,'changed_fields'=>$changed],JSON_THROW_ON_ERROR);
        } elseif (($input['action'] ?? '') === 'delete') {
            $id = $input['id'] ?? '';
            if (!is_scalar($id) || !preg_match('/^[1-9][0-9]*$/D', (string)$id)) throw new InvalidArgumentException('Invalid business ID');
            if (!$model->softDelete((string)$id)) {
                http_response_code(404);
                throw new InvalidArgumentException('Business not found');
            }
            echo json_encode(['success'=>true,'id'=>(string)$id]);
        } elseif (($input['action'] ?? '') === 'create') {
            $id = $model->create($input,$_SESSION['managed_candidates'] ?? []);
            echo json_encode(['success'=>true,'id'=>$id]);
        } else throw new InvalidArgumentException('Unknown action');
    }
} catch (Throwable $e) {
    if (http_response_code()<400) http_response_code($e instanceof InvalidArgumentException ? 400 : 500);
    error_log('Managed Businesses: ' . $e->getMessage());
    $fallback=($input['action'] ?? '')==='search_contacts' ? 'Contact search is unavailable. Check the Apollo connection and try again.' : 'Managed Businesses is unavailable. Check that its schema is up to date and the database is reachable.';
    echo json_encode(['success'=>false,'error'=>$e instanceof InvalidArgumentException ? $e->getMessage() : $fallback],JSON_INVALID_UTF8_SUBSTITUTE);
}
