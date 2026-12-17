<time datetime="{{ $competition->starts_at->toIso8601String() }}">{{ $competition->starts_at->format('d.m.Y H:i') }}</time>
– <time datetime="{{ $competition->ends_at->toIso8601String() }}">{{ $competition->ends_at->format('d.m.Y H:i') }}</time> UTC
