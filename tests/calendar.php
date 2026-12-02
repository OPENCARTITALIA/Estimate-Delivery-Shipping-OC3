<?php
require __DIR__ . '/../upload/system/library/estimate_delivery.php';
$tz = new DateTimeZone('Europe/Rome');
$week = array('Sat','Sun');
$tests = array(
 array('2026-12-04 16:59',0,$week,array(),'2026-12-04'),
 array('2026-12-04 17:00',0,$week,array(),'2026-12-07'),
 array('2026-12-04 17:00',1,$week,array(),'2026-12-08'),
 array('2026-12-04 16:00',1,$week,array('2026-12-07'),'2026-12-08'),
 array('2026-12-31 16:00',1,$week,array('2027-01-01'),'2027-01-04'),
 array('2028-02-28 12:00',1,$week,array(),'2028-02-29'),
 array('2026-12-05 10:00',0,$week,array(),'2026-12-07'),
 array('2026-12-02 12:00',0,array(),array('2026-12-02','2026-12-03'),'2026-12-04'),
 array('2026-12-02 12:00',0,array('Mon','Tue','Wed','Thu','Fri','Sat','Sun'),array(),null),
 array('2026-12-02 12:00','',$week,array(),null),
 array('2026-12-02 12:00',366,$week,array(),null)
);
$n=0;
foreach ($tests as $t) {
 $got=EstimateDelivery::calculate(new DateTimeImmutable($t[0],$tz),$t[1],$t[2],$t[3]);
 if ($got !== $t[4]) throw new RuntimeException('Calendar failure: '.json_encode(array($t,$got)));
 $n++;
}
foreach (array('2026-02-30','2026-13-01','2026-2-01','garbage') as $bad) { if (EstimateDelivery::dateValue($bad)!==null) throw new RuntimeException('Invalid date accepted'); $n++; }
if (EstimateDelivery::dateValue('29-02-2028')!=='2028-02-29') throw new RuntimeException('Legacy date'); $n++;
foreach (array(array('days'=>'-1'),array('days'=>'366'),array('days'=>'1.5'),array('days'=>1,'weekdays'=>array('Mon','Tue','Wed','Thu','Fri','Sat','Sun')),array('days'=>1,'holidays'=>'2026-02-30'),array('days'=>1,'color'=>'red'),array('days'=>array()),array('days'=>1,'weekdays'=>array(array()))) as $bad) {
 try { EstimateDelivery::normalize($bad); throw new RuntimeException('Invalid config accepted'); } catch (InvalidArgumentException $e) { $n++; }
}
$d=EstimateDelivery::normalize(array('days'=>'0','weekdays'=>$week,'holidays'=>"2026-12-25\n25-12-2026"));
if ($d['days']!==0 || count($d['holidays'])!==1) throw new RuntimeException('Normalization'); $n++;
echo "$n tests passed\n";
