<?php
require_once __DIR__.'/../app/models/Map.php';
function mapCheck($condition, $message) { if (!$condition) throw new RuntimeException($message); }
$model = (new ReflectionClass(Map::class))->newInstanceWithoutConstructor();
$ring = fn($coordinates) => '<LinearRing><coordinates>'.$coordinates.'</coordinates></LinearRing>';
$kml = '<kml xmlns="http://www.opengis.net/kml/2.2"><Document><Placemark><Point><coordinates>0,0</coordinates></Point></Placemark><Placemark><MultiGeometry>'.
    '<Polygon><outerBoundaryIs>'.$ring('174,-37 175,-37 175,-36 174,-36').'</outerBoundaryIs><innerBoundaryIs>'.$ring('174.2,-36.8 174.4,-36.8 174.4,-36.6 174.2,-36.6').'</innerBoundaryIs></Polygon>'.
    '<Polygon><outerBoundaryIs>'.$ring('-185,-38 -184,-38 -184,-37 -185,-37').'</outerBoundaryIs></Polygon>'.
    '</MultiGeometry></Placemark></Document></kml>';
$polygons = $model->parseKmlPolygons($kml);
mapCheck(count($polygons) === 2 && count($polygons[0]) === 2, 'All polygons and holes must be preserved');
mapCheck($polygons[1][0][0] === [-38.0,175.0], 'Longitudes must be normalized');
mapCheck($polygons[0][0][0] === end($polygons[0][0]), 'Unclosed rings must be closed');
mapCheck($model->parseKmlCoordinates($kml)[0] === [-37.0,174.0], 'Point placemarks must not replace polygon boundaries');
mapCheck($model->kmlSpatialWkt($kml) === 'MULTIPOLYGON(((174 -37,175 -37,175 -36,174 -36,174 -37),(174.2 -36.8,174.4 -36.8,174.4 -36.6,174.2 -36.6,174.2 -36.8)),((175 -38,176 -38,176 -37,175 -37,175 -38)))', 'Spatial query must include every ring in longitude/latitude order');
$withoutNamespace = str_replace(' xmlns="http://www.opengis.net/kml/2.2"','',$kml);
mapCheck($model->kmlSpatialWkt($withoutNamespace) === $model->kmlSpatialWkt($kml), 'Namespace-free KML must work');
$mediaMethod = new ReflectionMethod(Map::class, 'popupMedia');
$row = ['favicon_media'=>json_encode(['filename'=>'older.html','timestamp'=>null]), 'image_media'=>json_encode(['filename'=>'newer.html','timestamp'=>'2026-11-08 01:00:00','images'=>json_encode([['path'=>'data/website-media/photo.png','alt'=>'Office'],['source_url'=>'https://example.com/remote.jpg']])])];
$media = $mediaMethod->invoke($model, $row, '1234567890123456', 'Companies Office');
mapCheck(str_contains($media['favicon_url'],'filename=older.html'), 'Favicon must retain its own archive version');
mapCheck(count($media['images']) === 1 && str_contains($media['images'][0]['url'],'filename=newer.html'), 'Only downloaded photos should use their versioned media endpoint');
mapCheck(!str_contains(json_encode($media),'data/website-media'), 'Stored filesystem paths must not be exposed');
$columns = (new ReflectionMethod(Map::class, 'popupColumns'))->invoke($model, 'a.NZBN', 'Companies Office', 'NZBN');
mapCheck(substr_count($columns,'LIMIT 1') === 4 && substr_count($columns,'ORDER BY w.DownloadTimestamp DESC') === 4, 'Every enrichment lookup must select one latest available result');
echo "PASS: multiple KML polygons, holes, namespaces, point placemarks, closed rings, normalized longitudes, and versioned popup media.\n";
