<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BubbleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_publish_anonymous_post_and_comment(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('bubble.store'), [
            'body' => 'Hari ini terasa lebih ringan.',
            'tag' => 'Perlu dukungan',
        ])->assertRedirect();

        $post = Post::firstOrFail();
        $this->assertSame($user->id, $post->user_id);
        $this->assertSame('Hari ini terasa lebih ringan.', $post->body);
        $this->assertNotSame('Hari ini terasa lebih ringan.', $post->getRawOriginal('body'));

        $this->post(route('bubble.komentar', $post), [
            'body' => 'Pelan-pelan, kamu tidak sendirian.',
        ])->assertRedirect();

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $user->id,
        ]);

        $comment = Comment::firstOrFail();
        $this->assertSame('Pelan-pelan, kamu tidak sendirian.', $comment->body);
        $this->assertNotSame('Pelan-pelan, kamu tidak sendirian.', $comment->getRawOriginal('body'));

        $this->get(route('bubble'))
            ->assertOk()
            ->assertSee('Pelan-pelan, kamu tidak sendirian.')
            ->assertViewHas('posts', fn ($posts) => $posts->perPage() === 10);
    }

    public function test_each_user_gets_a_unique_anonymous_alias(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();

        $this->assertMatchesRegularExpression('/^Anonim\d{4}$/', $author->anonymous_name);
        $this->assertNotSame($author->anonymous_name, $other->anonymous_name);

        Post::create(['user_id' => $author->id, 'body' => 'Cerita dari penulis lain.']);

        $this->actingAs($other)
            ->get(route('bubble'))
            ->assertOk()
            ->assertSee($author->anonymous_name);
    }

    public function test_user_can_pick_and_remove_a_support_reaction(): void
    {
        $user = User::factory()->create();
        $post = Post::create([
            'user_id' => $user->id,
            'body' => 'Cerita anonim.',
        ]);

        $this->actingAs($user);

        $this->postJson(route('bubble.suka', $post), ['reaction' => 'peluk'])
            ->assertOk()
            ->assertJsonPath('reaction', 'peluk')
            ->assertJsonPath('likes', 1)
            ->assertJsonPath('counts.peluk', 1)
            ->assertJsonPath('counts.love', 0);

        $this->assertDatabaseHas('post_likes', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'reaction' => 'peluk',
        ]);

        auth()->logout();
        $this->get(route('bubble'))->assertOk()->assertSee('🤗');
        $this->actingAs($user);

        $this->postJson(route('bubble.suka', $post), ['reaction' => 'peluk'])
            ->assertOk()
            ->assertJsonPath('reaction', null)
            ->assertJsonPath('likes', 0);

        $this->assertDatabaseMissing('post_likes', [
            'post_id' => $post->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_user_can_toggle_like_and_report_post(): void
    {
        $user = User::factory()->create();
        $post = Post::create([
            'user_id' => $user->id,
            'body' => 'Cerita anonim.',
        ]);

        $this->actingAs($user);

        $this->postJson(route('bubble.suka', $post), ['reaction' => 'love'])
            ->assertOk()
            ->assertJsonPath('reaction', 'love')
            ->assertJsonPath('likes', 1)
            ->assertJsonPath('counts.love', 1);

        $this->post(route('bubble.lapor', $post), [
            'reason' => 'Spam atau penipuan',
            'note' => 'Catatan moderator.',
        ])->assertRedirect();

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $user->id,
            'reportable_id' => $post->id,
            'reportable_type' => Post::class,
            'status' => 'baru',
        ]);
    }

    public function test_user_can_delete_own_post_but_not_someone_elses(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $ownPost = Post::create(['user_id' => $user->id, 'body' => 'Postinganku.']);
        $otherPost = Post::create(['user_id' => $other->id, 'body' => 'Postingan orang lain.']);

        $this->actingAs($user)
            ->delete(route('bubble.destroy', $ownPost))
            ->assertRedirect();

        $this->assertDatabaseMissing('posts', ['id' => $ownPost->id]);

        $this->actingAs($user)
            ->delete(route('bubble.destroy', $otherPost))
            ->assertForbidden();

        $this->assertDatabaseHas('posts', ['id' => $otherPost->id]);
    }
}
