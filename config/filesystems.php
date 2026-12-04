<?php return ['default'=>'local','disks'=>['local'=>['driver'=>'local','root'=>storage_path('app/private'),'throw'=>true],'public'=>['driver'=>'local','root'=>storage_path('app/public'),'url'=>env('APP_URL').'/storage','visibility'=>'public','throw'=>true],
 // Hero/featured media is written straight into public/ (like course images) so it shows without storage:link or APP_URL.
 'featured'=>['driver'=>'local','root'=>public_path('featured-media'),'url'=>'/featured-media','visibility'=>'public','throw'=>true]],'links'=>[public_path('storage')=>storage_path('app/public')]];
