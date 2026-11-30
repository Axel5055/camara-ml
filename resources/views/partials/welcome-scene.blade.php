{{-- La animación se elige en config/welcome.php; si el valor no existe, se usa la original. --}}
@includeFirst(['partials.welcome.'.config('welcome.theme', 'original'), 'partials.welcome.original'])
