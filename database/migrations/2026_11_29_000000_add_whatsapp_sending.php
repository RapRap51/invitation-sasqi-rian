<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kirim undangan via WhatsApp:
     * - status terkirim per tamu (kapan & sebagai siapa)
     * - template pesan yang bisa diubah admin, diisi 3 template awal.
     */
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->timestamp('wa_sent_at')->nullable()->after('checkin_status');
            $table->string('wa_sent_as', 100)->nullable()->after('wa_sent_at');
        });

        Schema::create('wa_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->text('body');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $acara = "🗓️ *Hari/Tanggal* : Sabtu, 23 Januari 2027\n"
            . "🕚 *Waktu* : 11.00 – 14.00 WIB\n"
            . "📍 *Tempat* : Hotel Dafam Pacific Caesar Surabaya\n"
            . "Jl. Dr. Ir. Soekarno No. 45C, Surabaya";

        $penutup = "Informasi lengkap acara, petunjuk lokasi, dan konfirmasi kehadiran dapat dibuka melalui tautan berikut:\n"
            . "{link}\n\n"
            . "Undangan ini berlaku untuk *{jumlah} orang*. Mohon simpan *QR Code* pada undangan untuk ditunjukkan kepada petugas penerima tamu.\n\n"
            . "Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.\n\n"
            . "Wassalamu'alaikum Warahmatullahi Wabarakatuh.";

        $pembuka = "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\n"
            . "Kepada Yth.\nBapak/Ibu/Saudara/i\n*{nama}*\n\n";

        $now = now();

        DB::table('wa_templates')->insert([
            [
                'name' => 'Pengantin',
                'body' => $pembuka
                    . "Tanpa mengurangi rasa hormat, dengan penuh rasa syukur kami bermaksud mengundang Bapak/Ibu/Saudara/i untuk hadir pada acara pernikahan kami:\n\n"
                    . "*Sasqia & Rian*\n\n" . $acara . "\n\n" . $penutup
                    . "\n\nKami yang berbahagia,\n*Sasqia & Rian*",
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Orang Tua Sasqia',
                'body' => $pembuka
                    . "Tanpa mengurangi rasa hormat, dengan penuh rasa syukur kami bermaksud mengundang Bapak/Ibu/Saudara/i untuk hadir pada acara pernikahan putri kami:\n\n"
                    . "*Sasqia* dengan *Rian*\n\n" . $acara . "\n\n" . $penutup
                    . "\n\nKami yang berbahagia,\n*Bapak Patmanjaya, SE & Ibu Ida Wahyuniari, SH*",
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Orang Tua Rian',
                'body' => $pembuka
                    . "Tanpa mengurangi rasa hormat, dengan penuh rasa syukur kami bermaksud mengundang Bapak/Ibu/Saudara/i untuk hadir pada acara pernikahan putra kami:\n\n"
                    . "*Rian* dengan *Sasqia*\n\n" . $acara . "\n\n" . $penutup
                    . "\n\nKami yang berbahagia,\n*Bapak Ir. Adi Wijaya Sama & Ibu Ir. Christina Indrias Dwi*",
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_templates');

        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn(['wa_sent_at', 'wa_sent_as']);
        });
    }
};
