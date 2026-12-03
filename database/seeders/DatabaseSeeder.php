<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\ReadingProgress;
use App\Models\Review;
use App\Models\User;
use App\Models\VoteRecord;
use App\Models\VotingSession;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Admins, Contributors, and Users
        $admin = User::firstOrCreate(
            ['email' => 'admin@litera.app'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $candidateAdmin = User::firstOrCreate(
            ['email' => 'sarah.candidate@litera.app'],
            [
                'name' => 'Sarah Candidate',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $contributor = User::firstOrCreate(
            ['email' => 'contributor@litera.app'],
            [
                'name' => 'Jane Contributor',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $user = User::firstOrCreate(
            ['email' => 'reader@litera.app'],
            [
                'name' => 'John Reader',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_USER,
            ]
        );

        // Ensure mock binary files exist in private local disk
        $dummyEbookContent = "%PDF-1.4\n% Litera Community E-book Sample\n1 0 obj\n<< /Title (Litera Sample E-book) >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF";
        Storage::disk('local')->put('ebooks/sample_pride_and_prejudice.pdf', $dummyEbookContent);
        Storage::disk('local')->put('ebooks/sample_clean_code.epub', $dummyEbookContent);
        Storage::disk('local')->put('ebooks/sample_pending_book.pdf', $dummyEbookContent);

        // 2. Create Books
        $book1 = Book::create([
            'user_id' => $contributor->id,
            'title' => 'Pride and Prejudice',
            'author' => 'Jane Austen',
            'synopsis' => 'A classic romance novel depicting life in 19th-century England.',
            'cover_image_path' => null,
            'file_path' => 'ebooks/sample_pride_and_prejudice.pdf',
            'status' => Book::STATUS_APPROVED,
        ]);

        $book2 = Book::create([
            'user_id' => $contributor->id,
            'title' => 'The Art of Clean Architecture',
            'author' => 'Robert C. Martin',
            'synopsis' => 'A practical software architecture guide for modern systems.',
            'cover_image_path' => null,
            'file_path' => 'ebooks/sample_clean_code.epub',
            'status' => Book::STATUS_APPROVED,
        ]);

        $book3 = Book::create([
            'user_id' => $contributor->id,
            'title' => 'Pending Community E-book',
            'author' => 'Alex Developer',
            'synopsis' => 'Waiting for admin moderation.',
            'cover_image_path' => null,
            'file_path' => 'ebooks/sample_pending_book.pdf',
            'status' => Book::STATUS_PENDING,
        ]);

        // 3. Create Reading Progress
        ReadingProgress::create([
            'user_id' => $user->id,
            'book_id' => $book1->id,
            'last_page' => 42,
            'percentage' => 35.5,
            'status' => ReadingProgress::STATUS_READING,
        ]);

        ReadingProgress::create([
            'user_id' => $user->id,
            'book_id' => $book2->id,
            'last_page' => 250,
            'percentage' => 100.0,
            'status' => ReadingProgress::STATUS_FINISHED,
        ]);

        // 4. Create Reviews
        Review::create([
            'user_id' => $user->id,
            'book_id' => $book1->id,
            'rating' => 5,
            'comment' => 'Fantastic read! Great formatting on mobile reader.',
        ]);

        Review::create([
            'user_id' => $contributor->id,
            'book_id' => $book2->id,
            'rating' => 4,
            'comment' => 'Very insightful book for backend developers.',
        ]);

        // 5. Create Voting Session & Votes
        $votingSession = VotingSession::create([
            'title' => 'Community Moderator & Admin Election 2026',
            'description' => 'Vote for the next community admin representative to help moderate submissions.',
            'deadline' => now()->addDays(7),
            'is_active' => true,
        ]);

        VoteRecord::create([
            'voting_session_id' => $votingSession->id,
            'user_id' => $user->id,
            'candidate_user_id' => $candidateAdmin->id,
        ]);

        $this->call([
            VotingSessionSeeder::class,
            BookSeeder::class,
        ]);
    }
}
