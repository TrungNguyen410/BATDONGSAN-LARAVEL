<?php

namespace App\ViewModels;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Format\ViDate;
use App\Support\Locations;

/**
 * Rows and columns of the admin DataTables (BrokersSection, PropertiesSection, AuditLogSection).
 * Row keys match the React objects so that search and sort read the same raw values.
 */
class AdminTables
{
    public const BROKER_COLUMNS = [
        ['key' => 'fullName', 'label' => 'Họ tên'],
        ['key' => 'phone', 'label' => 'SĐT'],
        ['key' => 'email', 'label' => 'Email'],
        ['key' => 'status', 'label' => 'Trạng thái', 'sortable' => false],
    ];

    public const BROKER_SEARCH = ['fullName', 'username', 'email', 'phone'];

    public const PROPERTY_COLUMNS = [
        ['key' => 'title', 'label' => 'Bài đăng'],
        ['key' => 'broker', 'label' => 'Môi giới', 'sortable' => false],
        ['key' => 'ward', 'label' => 'Phường'],
        ['key' => 'category', 'label' => 'Danh mục'],
        ['key' => 'priceLabel', 'label' => 'Giá'],
        ['key' => 'rawStatus', 'label' => 'Trạng thái'],
        ['key' => 'createdAt', 'label' => 'Ngày tạo'],
        ['key' => 'actions', 'label' => 'Thao tác', 'sortable' => false],
    ];

    public const PROPERTY_SEARCH = ['title', 'address', 'priceLabel'];

    public const AUDIT_COLUMNS = [
        ['key' => 'createdAt', 'label' => 'Thời gian'],
        ['key' => 'action', 'label' => 'Hành động'],
        ['key' => 'targetLabel', 'label' => 'Đối tượng'],
        ['key' => 'detail', 'label' => 'Chi tiết'],
    ];

    public const AUDIT_SEARCH = ['targetLabel', 'detail', 'actorEmail'];

    /** @param list<User> $brokers */
    public static function brokerRows(array $brokers): array
    {
        return array_map(fn (User $broker) => [
            'id' => $broker->id,
            'fullName' => $broker->full_name,
            'username' => $broker->username,
            'email' => $broker->email,
            'phone' => $broker->phone,
            'role' => $broker->role?->value,
            'status' => $broker->status?->value,
        ], $brokers);
    }

    public static function brokerCsv(): array
    {
        return ['status' => fn (array $row) => $row['status'] === 'ACTIVE' ? 'Hoạt động' : 'Đã khóa'];
    }

    /** @param list<ListingView> $listings */
    public static function propertyRows(array $listings): array
    {
        return array_map(fn (ListingView $listing) => [
            'id' => $listing->id,
            'title' => $listing->title,
            'address' => $listing->address,
            'priceLabel' => $listing->priceLabel,
            'ward' => $listing->ward,
            'category' => $listing->category,
            'rawStatus' => $listing->rawStatus,
            'statusLabel' => $listing->statusLabel,
            'createdAt' => ViDate::isoInstant($listing->createdAt),
            'createdAtDate' => $listing->createdAt,
            'brokerName' => $listing->broker['name'] ?? null,
            'broker' => $listing->broker,
        ], $listings);
    }

    public static function propertyCsv(): array
    {
        return [
            'broker' => fn (array $row) => $row['brokerName'] ?: 'Công Tín Land',
            'ward' => fn (array $row) => Locations::wardLabel($row['ward']),
            'category' => fn (array $row) => self::categoryLabel($row['category']),
            'rawStatus' => fn (array $row) => $row['statusLabel'] ?: $row['rawStatus'],
            'createdAt' => fn (array $row) => self::propertyDate($row),
            'actions' => fn () => '',
        ];
    }

    /** formatDate() of PropertiesSection.jsx: { dateStyle: 'short' }. */
    public static function propertyDate(array $row): string
    {
        return $row['createdAtDate'] ? ViDate::shortDate($row['createdAtDate']) : 'Đang cập nhật';
    }

    /** categoryLabel() of data/locations.js: the slug itself when unknown. */
    public static function categoryLabel(?string $slug): string
    {
        foreach (Locations::CATEGORIES as $category) {
            if ($category['slug'] === $slug) {
                return $category['label'];
            }
        }

        return (string) $slug;
    }

    /** @param list<AuditLog> $logs */
    public static function auditRows(array $logs): array
    {
        return array_map(fn (AuditLog $log) => [
            'id' => $log->id,
            'createdAt' => ViDate::isoInstant($log->timestamp),
            'createdAtDate' => $log->timestamp,
            'action' => $log->action?->value,
            'actorEmail' => $log->actor?->email,
            'targetLabel' => $log->target_label,
            'detail' => $log->detail,
        ], $logs);
    }

    public static function auditCsv(): array
    {
        return ['action' => fn (array $row) => AdminWorkspace::AUDIT_ACTION_LABELS[$row['action']] ?? $row['action']];
    }
}
