<?php
$this->assign('title', 'Edit Playlist');
echo $this->element('Admin/Playlists/_form', [
    'playlist' => $playlist,
    'dealers' => $dealers,
    'devices' => $devices,
    'wilayahList' => $wilayahList,
    'kategoriList' => $kategoriList,
    'apiKey' => $apiKey,
]);
