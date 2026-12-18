export type Json =
  | string
  | number
  | boolean
  | null
  | { [key: string]: Json | undefined }
  | Json[];

type Table<Row, Insert, Update = Partial<Insert>> = {
  Row: Row;
  Insert: Insert;
  Update: Update;
  Relationships: [];
};

export type Database = {
  public: {
    Tables: {
      profiles: Table<
        {
          id: string;
          name: string;
          profile_image: string | null;
          profile_bio: string;
          created_at: string;
          updated_at: string;
        },
        {
          id: string;
          name?: string;
          profile_image?: string | null;
          profile_bio?: string;
          created_at?: string;
          updated_at?: string;
        }
      >;
      user_roles: Table<
        { user_id: string; role: string; created_at: string },
        { user_id: string; role: string; created_at?: string }
      >;
      user_role_requests: Table<
        {
          id: number;
          user_id: string;
          role: string;
          status: string;
          requested_at: string;
          reviewed_at: string | null;
          reviewed_by: string | null;
        },
        {
          id?: number;
          user_id: string;
          role: string;
          status?: string;
          requested_at?: string;
          reviewed_at?: string | null;
          reviewed_by?: string | null;
        }
      >;
      news_categories: Table<
        {
          id: number;
          slug: string;
          name: string;
          description: string;
          created_at: string;
        },
        {
          id?: number;
          slug: string;
          name: string;
          description?: string;
          created_at?: string;
        }
      >;
      articles: Table<
        {
          id: string;
          author_id: string;
          category_id: number;
          slug: string;
          title: string;
          excerpt: string;
          body: string;
          featured_image: string | null;
          is_flash: boolean;
          is_top: boolean;
          is_breaking: boolean;
          is_trending: boolean;
          status: string;
          review_note: string;
          created_at: string;
          updated_at: string;
          published_at: string | null;
          view_count: number;
        },
        {
          id?: string;
          author_id: string;
          category_id: number;
          slug: string;
          title: string;
          excerpt: string;
          body: string;
          featured_image?: string | null;
          is_flash?: boolean;
          is_top?: boolean;
          is_breaking?: boolean;
          is_trending?: boolean;
          status?: string;
          review_note?: string;
          created_at?: string;
          updated_at?: string;
          published_at?: string | null;
          view_count?: number;
        }
      >;
      custom_pages: Table<
        {
          id: string;
          title: string;
          slug: string;
          body: string;
          status: string;
          created_by: string | null;
          updated_by: string | null;
          created_at: string;
          updated_at: string;
          published_at: string | null;
        },
        {
          id?: string;
          title: string;
          slug: string;
          body: string;
          status?: string;
          created_by?: string | null;
          updated_by?: string | null;
          created_at?: string;
          updated_at?: string;
          published_at?: string | null;
        }
      >;
      site_settings: Table<
        {
          setting_key: string;
          hero_image: string | null;
          founder_signature: string | null;
          updated_at: string;
          updated_by: string | null;
        },
        {
          setting_key: string;
          hero_image?: string | null;
          founder_signature?: string | null;
          updated_at?: string;
          updated_by?: string | null;
        }
      >;
    };
    Views: Record<string, never>;
    Functions: {
      initialize_first_admin: {
        Args: { target_user_id: string };
        Returns: undefined;
      };
      review_role_request: {
        Args: { request_id: number; approve: boolean };
        Returns: undefined;
      };
      submit_article: {
        Args: { article_id: string };
        Returns: undefined;
      };
      review_article: {
        Args: { article_id: string; review_action: string; feedback?: string };
        Returns: undefined;
      };
      increment_article_views: {
        Args: { article_id: string };
        Returns: number;
      };
    };
    Enums: Record<string, never>;
    CompositeTypes: Record<string, never>;
  };
};
