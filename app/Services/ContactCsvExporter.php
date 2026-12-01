<?php

namespace App\Services;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactCsvExporter
{
    private const HEADER = [
        'ID',
        '氏名',
        '性別',
        'メールアドレス',
        '電話番号',
        '住所',
        '建物名',
        'お問い合わせの種類',
        'お問い合わせ内容',
        '作成日時',
    ];

    public function download(Builder $query): StreamedResponse
    {
        $fileName = 'contacts_'.now()->format('YmdHis').'.csv';

        return response()->streamDownload(function () use ($query) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, self::HEADER);

            $query->with('category')->lazy()->each(function (Contact $contact) use ($stream) {
                fputcsv($stream, $this->toRow($contact));
            });

            fclose($stream);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function toRow(Contact $contact): array
    {
        return [
            $contact->id,
            $contact->full_name,
            $contact->gender_label,
            $contact->email,
            $contact->tel,
            $contact->address,
            $contact->building,
            $contact->category?->content,
            $contact->detail,
            $contact->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
