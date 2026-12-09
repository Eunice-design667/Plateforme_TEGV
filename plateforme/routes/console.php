<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tegv:anniversaires')
    ->dailyAt(config('tegv.birthday_time'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('tegv:photos-facebook')
    ->weeklyOn(2, '05:30')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('tegv:supprimer-comptes')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('tegv:nettoyer-medias')
    ->dailyAt('03:30')
    ->withoutOverlapping()
    ->onOneServer();
