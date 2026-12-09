<?php

namespace Tests\Feature;

use App\Enums\AnnouncementMediaType;
use App\Models\Announcement;
use App\Models\AnnouncementMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AnnouncementMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');
        Storage::disk('media')->buildTemporaryUploadUrlsUsing(
            fn (string $path) => ['url' => "https://stockage.test/{$path}", 'headers' => []],
        );
    }

    public function test_a_photo_is_resized_and_kept_for_its_sender(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->postJson(route('announcement-media.photos.store'), ['photo' => UploadedFile::fake()->image('culte.jpg', 2400, 1200)])
            ->assertCreated()
            ->assertJsonPath('type', 'image');

        $media = $member->announcementMedia()->sole();
        $this->assertNull($media->announcement_id);
        $this->assertSame(1600, getimagesizefromstring(Storage::disk('media')->get($media->path))[0]);
    }

    public function test_a_photo_that_is_not_an_image_is_refused(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('announcement-media.photos.store'), ['photo' => UploadedFile::fake()->create('virus.html', 10, 'text/html')])
            ->assertJsonValidationErrorFor('photo');

        $this->assertDatabaseEmpty('announcement_media');
    }

    public function test_a_video_receives_an_address_to_be_sent_to_the_storage(): void
    {
        $member = User::factory()->create();

        $response = $this->actingAs($member)
            ->postJson(route('announcement-media.videos.store'), ['type' => 'video/quicktime', 'size' => 20_000_000])
            ->assertCreated();

        $media = $member->announcementMedia()->sole();
        $this->assertSame(AnnouncementMediaType::Video, $media->type);
        $this->assertStringEndsWith('.mov', $media->path);
        $response->assertJsonPath('uploadUrl', "https://stockage.test/{$media->path}");
    }

    /**
     * @param  array{type: string, size: int}  $video
     */
    #[DataProvider('refusedVideos')]
    public function test_a_video_too_large_or_of_another_type_is_refused(array $video, string $field): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('announcement-media.videos.store'), $video)
            ->assertJsonValidationErrorFor($field);

        $this->assertDatabaseEmpty('announcement_media');
    }

    /**
     * @return array<string, array{array{type: string, size: int}, string}>
     */
    public static function refusedVideos(): array
    {
        return [
            'too large' => [['type' => 'video/mp4', 'size' => 50 * 1024 * 1024 + 1], 'size'],
            'not a video' => [['type' => 'text/html', 'size' => 100], 'type'],
        ];
    }

    public function test_guests_cannot_send_files(): void
    {
        $this->postJson(route('announcement-media.photos.store'))->assertUnauthorized();
        $this->postJson(route('announcement-media.videos.store'))->assertUnauthorized();
    }

    public function test_files_follow_the_information_from_proposal_to_publication(): void
    {
        $member = User::factory()->create();
        $photo = AnnouncementMedia::factory()->for($member)->create();
        $video = $this->sentVideo($member);

        $this->actingAs($member)
            ->post(route('announcements.store'), [...$this->text(), 'media' => ['', $video->id, $photo->id]])
            ->assertRedirect(route('home'));

        $announcement = Announcement::sole();
        $this->assertSame([$video->id, $photo->id], $announcement->media->modelKeys());

        $leader = User::factory()->deacon()->create();
        $this->actingAs($leader)->get(route('leader.announcements.edit', $announcement))->assertSee($video->url)->assertSee($photo->url);
        $this->actingAs($leader)->put(route('leader.announcements.update', $announcement), [...$this->text(), 'media' => ['', $video->id, $photo->id]]);

        $this->actingAs($member)->get(route('home'))->assertSee($video->url)->assertSee($photo->url);
        $this->actingAs($member)->get(route('announcements.index'))->assertSee($video->url)->assertSee($photo->url);
    }

    public function test_a_member_cannot_use_the_files_of_another(): void
    {
        $media = AnnouncementMedia::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('announcements.store'), [...$this->text(), 'media' => [$media->id]])
            ->assertSessionHasErrors('media');

        $this->assertDatabaseEmpty('announcements');
        $this->assertNull($media->refresh()->announcement_id);
    }

    public function test_a_video_that_did_not_arrive_is_refused(): void
    {
        $member = User::factory()->create();
        $video = AnnouncementMedia::factory()->video()->for($member)->create();

        $this->actingAs($member)
            ->post(route('announcements.store'), [...$this->text(), 'media' => [$video->id]])
            ->assertSessionHasErrors('media');

        $this->assertDatabaseEmpty('announcements');
    }

    public function test_a_video_heavier_than_declared_is_refused(): void
    {
        config(['tegv.announcement_media.video_max_mb' => 1]);
        $member = User::factory()->create();
        $video = $this->sentVideo($member, str_repeat('a', 1024 * 1024 + 1));

        $this->actingAs($member)
            ->post(route('announcements.store'), [...$this->text(), 'media' => [$video->id]])
            ->assertSessionHasErrors('media');
    }

    public function test_the_number_of_files_is_limited_and_the_choice_is_kept(): void
    {
        config(['tegv.announcement_media.max_files' => 1]);
        $member = User::factory()->create();
        $photos = AnnouncementMedia::factory()->count(2)->for($member)->create();

        $this->actingAs($member)
            ->from(route('announcements.create'))
            ->followingRedirects()
            ->post(route('announcements.store'), [...$this->text(), 'media' => $photos->modelKeys()])
            ->assertSee('Vous pouvez joindre 1 photos ou vidéos au maximum.')
            ->assertViewHas('media', fn ($media) => $media->modelKeys() === $photos->modelKeys());
    }

    public function test_a_leader_removes_a_file_and_adds_one_before_publishing(): void
    {
        $leader = User::factory()->pastor()->create();
        $announcement = Announcement::factory()->create();
        $kept = $this->attachedPhoto($announcement);
        $removed = $this->attachedPhoto($announcement);
        $added = AnnouncementMedia::factory()->for($leader)->create();

        $this->actingAs($leader)
            ->put(route('leader.announcements.update', $announcement), [...$this->text(), 'media' => ['', $kept->id, $added->id]])
            ->assertRedirect(route('leader.dashboard'));

        $this->assertSame([$kept->id, $added->id], $announcement->media()->pluck('id')->all());
        Storage::disk('media')->assertMissing($removed->path);
        Storage::disk('media')->assertExists($kept->path);
    }

    public function test_removing_every_file_is_kept_but_an_absent_field_changes_nothing(): void
    {
        $leader = User::factory()->pastor()->create();
        $announcement = Announcement::factory()->create();
        $this->attachedPhoto($announcement);

        $this->actingAs($leader)->put(route('leader.announcements.update', $announcement), $this->text());
        $this->assertSame(1, $announcement->media()->count());

        $this->actingAs($leader)->put(route('leader.announcements.update', $announcement), [...$this->text(), 'media' => ['']]);
        $this->assertSame(0, $announcement->media()->count());
    }

    public function test_withdrawing_an_information_deletes_its_files(): void
    {
        $announcement = Announcement::factory()->create();
        $photo = $this->attachedPhoto($announcement);

        $this->actingAs(User::factory()->deacon()->create())->delete(route('leader.announcements.destroy', $announcement));

        $this->assertModelMissing($photo);
        Storage::disk('media')->assertMissing($photo->path);
    }

    public function test_the_daily_task_removes_only_old_files_without_information(): void
    {
        $old = AnnouncementMedia::factory()->create(['created_at' => now()->subDays(2)]);
        $recent = AnnouncementMedia::factory()->create();
        $used = $this->attachedPhoto(Announcement::factory()->create(), ['created_at' => now()->subDays(2)]);
        Storage::disk('media')->put($old->path, 'photo');

        $this->artisan('tegv:nettoyer-medias')->assertSuccessful();

        $this->assertModelMissing($old);
        Storage::disk('media')->assertMissing($old->path);
        $this->assertModelExists($recent);
        $this->assertModelExists($used);
    }

    public function test_deleting_an_account_deletes_the_files_of_its_information(): void
    {
        $member = User::factory()->create(['deletion_requested_at' => now()->subDays(31)]);
        $ofMember = $this->attachedPhoto(Announcement::factory()->for($member, 'author')->create());
        $ofAnother = $this->attachedPhoto(Announcement::factory()->create());

        $this->artisan('tegv:supprimer-comptes')->assertSuccessful();

        Storage::disk('media')->assertMissing($ofMember->path);
        Storage::disk('media')->assertExists($ofAnother->path);
        $this->assertModelExists($ofAnother);
    }

    /**
     * @return array{title: string, body: string}
     */
    private function text(): array
    {
        return ['title' => 'Retour en images', 'body' => 'Les photos et la vidéo du culte.'];
    }

    private function sentVideo(User $member, string $content = 'video'): AnnouncementMedia
    {
        $video = AnnouncementMedia::factory()->video()->for($member)->create();
        Storage::disk('media')->put($video->path, $content);

        return $video;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function attachedPhoto(Announcement $announcement, array $attributes = []): AnnouncementMedia
    {
        $photo = AnnouncementMedia::factory()->for($announcement)->create($attributes);
        Storage::disk('media')->put($photo->path, 'photo');

        return $photo;
    }
}
