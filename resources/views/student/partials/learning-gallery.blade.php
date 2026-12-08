<div class="learning-gallery" aria-label="Level {{ $level }} screenshots">
    @foreach ($images as $image)
        @php($imagePath = 'images/lessons/'.$image['file'])
        @php($imageUrl = asset($imagePath).'?v='.filemtime(public_path($imagePath)))
        @php($prioritizeImage = ($priority ?? false) && $loop->first)
        <figure class="learning-image {{ $loop->first || count($images) === 2 ? 'learning-image-featured' : '' }}">
            <a class="learning-image-link" href="{{ $imageUrl }}" target="_blank" rel="noopener" aria-label="Open full-size {{ strtolower($image['caption']) }} screenshot (new tab)">
                <img src="{{ $imageUrl }}" alt="{{ $image['alt'] }}" width="1920" height="1080" loading="{{ $prioritizeImage ? 'eager' : 'lazy' }}" decoding="async" @if ($prioritizeImage) fetchpriority="high" @endif>
                <span class="learning-image-hint" aria-hidden="true">View full image <span>&nearr;</span></span>
            </a>
            <figcaption><span aria-hidden="true">0{{ $loop->iteration }}</span>{{ $image['caption'] }}</figcaption>
        </figure>
    @endforeach
</div>
