@extends('layouts.app')

@section('title', 'Home')

@section('content')
<style>
.home-back {
  position: relative;
}

.home-back img {
  display: block;
  width: 100%;
  height: auto;
}

.home-controls {
  position: absolute;
  top: 50%;
  left: 50%;
  display: flex;
  flex-direction: column;
  gap: 12px;
  width: min(calc(100% - 32px), 520px);
  padding: 16px;
  transform: translate(-50%, -50%);
  /* background: rgba(0, 0, 0, 0.32); */
  border-radius: 8px;
}

.home-search {
  display: flex;
  width: 100%;
  margin: 0;
}

.home-search .search {
  display: flex;
  width: 100%;
}

.home-search input {
  min-width: 0;
  flex: 1;
}

.home-actions {
  display: flex;
  gap: 12px;
}

.home-action {
  flex: 1;
}

.btn-act{
  background-color: #A8CF45 !important;
}

.btn-com{
  background-color: #F58634 !important;
}

.btn-view-all{
  background-color: #35c6c5 !important;
  color: #173d3d !important;
}

@media (max-width: 1199.98px) {
  .home-controls {
    top: 54%;
  }
}

@media (max-width: 991.98px) {
  .home-controls {
    top: 58%;
  }
}

@media (max-width: 767.98px) {
  .home-controls {
    top: 62%;
  }
}

@media (max-width: 575.98px) {
  .home-controls {
    top: 66%;
  }
}

@media (max-width: 420px) {
  .home-controls {
    top: 70%;
    gap: 8px;
    padding: 10px;
  }

  .home-search input,
  .home-search button,
  .home-action {
    font-size: clamp(0.7rem, 3.2vw, 0.8rem);
  }

  .home-actions {
    gap: 8px;
  }

  .home-action {
    padding: 6px 8px;
  }
}
</style>

    @php($backgroundUrl = $homeBackground ? '/storage/' . ltrim($homeBackground, '/') : asset('images/TopPicture.png'))
    @switch('__translation_driven_home__')
        @case('ja')
        <section class="home-back">
          <img class="img-fluid w-100" src="{{ $backgroundUrl }}" alt="Sana All Community">
          <div class="home-controls">
            <form class="toolbar home-search" method="GET" action="{{ route('search') }}">
              <div class="search">
                <label class="visually-hidden" for="search">検索</label>
                <input class="form-control" id="search" type="search" name="search" value="{{ request('search') }}"
                  placeholder="Search">
                <button type="submit" aria-label="Search" title="Search" class="btn btn-primary">
                  <i class="fa-solid fa-magnifying-glass text-white bg-primary"></i>
                </button>
              </div>
            </form>
            <div class="home-actions">
              <a href="{{ route('events.index')}}" class="btn btn-act text-white home-action border border-radius rounded-white">アクティビティ</a>
              <a href="{{ route('community.index')}}" class="btn btn-com text-white home-action border border-radius rounded-white">コミュニティ</a>
              <a href="{{ route('browse.index') }}" class="btn btn-view-all home-action border border-radius rounded-white">{{ __('View All') }}</a>
            </div>
          </div>
        </section>
             
             @break
         @default
             <section class="home-back">
              <img class="img-fluid w-100" src="{{ $backgroundUrl }}" alt="Sana All Community">
              <div class="home-controls">
                <form class="toolbar home-search" method="GET" action="{{ route('search') }}">
                  <div class="search">
                    <label class="visually-hidden" for="search">Search</label>
                    <input class="form-control" id="search" type="search" name="search" value="{{ request('search') }}"
                      placeholder="{{ __('Search') }}">
                    <button type="submit" aria-label="{{ __('Search') }}" title="{{ __('Search') }}" class="btn btn-primary">
                      <i class="fa-solid fa-magnifying-glass text-white bg-primary"></i>
                    </button>
                  </div>
                </form>
                <div class="home-actions">
                  <a href="{{ route('events.index')}}" class="btn btn-act text-white home-action border border-radius rounded-white">{{ __('Activity') }}</a>
                  <a href="{{ route('community.index')}}" class="btn btn-com text-white home-action border border-radius rounded-white">{{ __('Community') }}</a>
                  <a href="{{ route('browse.index') }}" class="btn btn-view-all home-action border border-radius rounded-white">{{ __('View All') }}</a>
                </div>
              </div>
            </section>
             @break
     @endswitch
    

@endsection