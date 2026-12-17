<?php
declare(strict_types=1);

use App\Services\PlayerService;
use App\Services\TransferService;
use App\Services\SquadImportService;
use App\Services\SquadService;
use App\Strategies\PlayingTimeStrategy;
use App\Strategies\SeasonPointsStrategy;
use App\Strategies\RecentFormStrategy;
use App\Adapters\FplSquadAdapter;
require_once __DIR__ . '/bootstrap.php';
function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
    echo "OK: $message\n";
}
function reject(callable $fn): bool {
    try { $fn(); } catch (InvalidArgumentException $exception) { return true; }
    return false;
}
$pdo = null;
$users = [];
$status = 0;
try {
    $catalog = [
        ['id'=>1,'position'=>'GK','club_id'=>1,'price'=>50],
        ['id'=>2,'position'=>'DEF','club_id'=>2,'price'=>50],
        ['id'=>3,'position'=>'MID','club_id'=>2,'price'=>60],
        ['id'=>4,'position'=>'FWD','club_id'=>2,'price'=>60],
        ['id'=>5,'position'=>'GK','club_id'=>2,'price'=>50],
        ['id'=>6,'position'=>'GK','club_id'=>3,'price'=>51],
        ['id'=>7,'position'=>'GK','club_id'=>3,'price'=>50],
        ['id'=>8,'position'=>'DEF','club_id'=>3,'price'=>45],
        ['id'=>9,'position'=>'GK','club_id'=>1,'price'=>45]
    ];
    $eligible = TransferService::eligible([1,2,3,4], 1, $catalog, 220);
    check(array_column($eligible, 'id') === [7,9], 'Same position, club limit, budget and membership enforced');
    check($eligible[0]['remaining_budget'] === 0, 'Exact budget allowed');
    check(reject(fn()=>TransferService::eligible([1,2], 7, $catalog, 220)), 'Outgoing must be selected');
    $candidates = [
        ['id'=>7,'total_points'=>-1,'recent_average_points'=>null,'recent_total_minutes'=>300],
        ['id'=>9,'total_points'=>-1,'recent_average_points'=>0,'recent_total_minutes'=>200],
        ['id'=>10,'total_points'=>null,'recent_average_points'=>null,'recent_total_minutes'=>null]
    ];
    check(TransferService::best($candidates,new SeasonPointsStrategy())['id'] === 7,'Negative points, null exclusion and tie-break');
    check(TransferService::best($candidates,new RecentFormStrategy())['id'] === 9,'Known zero beats missing form');
    check(TransferService::best($candidates,new PlayingTimeStrategy())['id'] === 7,'Independent playing time strategy');
    check(TransferService::best([],new SeasonPointsStrategy()) === null,'No eligible candidates');
    $weeks = array_fill(0,5,['total_points'=>2,'minutes'=>90,'fixture_count'=>1,'expected_demo_fixtures'=>1]);
    foreach ($weeks as $i=>&$week) $week['gameweek_number']=$i+1;
    unset($week);
    $weeks[2]=['gameweek_number'=>3,'total_points'=>null,'minutes'=>null,'fixture_count'=>null,'expected_demo_fixtures'=>0];
    $metrics=PlayerService::calculateMetrics(['price'=>50,'total_points'=>8],$weeks);
    check((float)$metrics['recent_average_points'] === 1.6 && $metrics['recent_total_minutes'] === 360,'Confirmed blank counts as zero');
    $weeks[2]['expected_demo_fixtures']=1;
    check(PlayerService::calculateMetrics(['price'=>50,'total_points'=>8],$weeks)['recent_average_points']===null,'Missing scheduled fixture remains unknown');
    $adapter=new FplSquadAdapter(true);
    $import=$adapter->retrieve(1001);
    check(count($import['external_ids'])===15 && $import['gameweek_number']===15,'Adapter normalizes demo payload');
    check(reject(fn()=>$adapter->retrieve(1002)),'Unknown demo manager rejected');
    check(reject(fn()=>SquadImportService::mapPlayers($import['external_ids'],[])),'Unmapped external player rejected');
    $payload=['entry_history'=>['event'=>15],'picks'=>array_fill(0,15,['element'=>1])];
    check(reject(fn()=>FplSquadAdapter::adapt($payload,1001,15,'DEMO')),'Duplicate external picks rejected');
    if (in_array('--logic-only',$argv,true)) { echo "Version 0.3 logic checks passed.\n"; exit; }
    $pdo=createDatabaseConnection();
    $repo=table('Squads');
    $service=new SquadService($repo);
    $preview=(new SquadImportService($repo,$adapter))->preview('DEMO',1001);
    $insert=$pdo->prepare('INSERT INTO users (email,password_hash) VALUES (?,?)');
    for ($i=0;$i<2;$i++) { $insert->execute(['v03-' . bin2hex(random_bytes(8)) . '@example.test',password_hash('demo-password-123',PASSWORD_DEFAULT)]); $users[]=(int)$pdo->lastInsertId(); }
    $id=$service->save($users[0],'DEMO',['name'=>'Imported sample','budget'=>1000,'player_ids'=>$preview['player_ids']],$preview);
    check($id!==null,'Imported squad saved atomically');
    $saved=$service->getEditor($users[0],'DEMO')['squads'][0];
    check((int)$saved['manager_id']===1001 && (int)$saved['gameweek_number']===15 && $saved['validation']['complete'],'Provenance and full squad stored');
    $transfer=new TransferService($repo,table('Players'));
    $result=$transfer->recommend($users[0],'DEMO',$id,$preview['player_ids'][0]);
    check($result['eligible_count']>0 && $result['recommendations']['season_points']!==null,'Recommendations retrieved');
    check($transfer->recommend($users[1],'DEMO',$id,$preview['player_ids'][0])===null,'Other user cannot retrieve recommendations');
    check($transfer->recommend($users[0],'NO_SUCH_SEASON',$id,$preview['player_ids'][0])===null,'Season isolation');
    $service->save($users[0],'DEMO',['id'=>$id,'name'=>'Edited copy','budget'=>1000,'player_ids'=>array_slice($preview['player_ids'],0,14)]);
    check((int)$service->getEditor($users[0],'DEMO')['squads'][0]['manager_id']===1001,'Source provenance retained after editing');
    check($service->delete($users[0],'DEMO',['id'=>$id]),'Delete imported copy');
    $stmt=$pdo->prepare('SELECT COUNT(*) FROM squad_imports WHERE squad_id=?'); $stmt->execute([$id]);
    check((int)$stmt->fetchColumn()===0,'Provenance deleted with squad');
    echo "Transfer and import checks passed.\n";
} catch (Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL); $status=1; }
finally { if ($pdo && $users) { $stmt=$pdo->prepare('DELETE FROM users WHERE id=?'); foreach ($users as $user) $stmt->execute([$user]); } }
exit($status);
