<?php

namespace App\Enums;

enum Emotion: string
{
    case Good = 'good';
    case Okay = 'okay';
    case Bad = 'bad';
    case Sad = 'sad';
    case Angry = 'angry';
    case Scared = 'scared';
    case DontKnow = 'dont_know';
}
