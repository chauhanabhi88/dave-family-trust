<x-theme::frontend.story-card
    :image="$story->photo_url" :thumb="$story->thumb_url" :alt="$story->public_name" :eyebrow="$story->purpose"
    :title="trim($story->public_name.($story->city ? ' · '.$story->city : ''))" :text="$story->story" :meta="$story->meta_label" />
