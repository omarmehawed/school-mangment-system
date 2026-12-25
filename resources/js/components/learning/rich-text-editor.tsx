import Image from '@tiptap/extension-image';
import Link from '@tiptap/extension-link';
import { Table } from '@tiptap/extension-table';
import TableCell from '@tiptap/extension-table-cell';
import TableHeader from '@tiptap/extension-table-header';
import TableRow from '@tiptap/extension-table-row';
import { EditorContent, useEditor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import { Bold, Heading2, Heading3, Image as ImageIcon, Italic, Link as LinkIcon, List, ListOrdered, Table as TableIcon } from 'lucide-react';
import { Button } from '@/components/ui/button';

type Props = {
    value: string;
    onChange: (html: string) => void;
    placeholder?: string;
    dir?: 'ltr' | 'rtl';
};

export function RichTextEditor({ value, onChange, dir }: Props) {
    const editor = useEditor({
        extensions: [
            StarterKit,
            Link.configure({ openOnClick: false }),
            Image,
            Table.configure({ resizable: false }),
            TableRow,
            TableHeader,
            TableCell,
        ],
        content: value,
        onUpdate: ({ editor: ed }) => {
            onChange(ed.getHTML());
        },
        editorProps: {
            attributes: {
                class: 'prose prose-sm dark:prose-invert max-w-none min-h-[220px] p-3 focus:outline-none',
                ...(dir ? { dir } : {}),
            },
        },
    });

    if (!editor) {
        return null;
    }

    const addLink = () => {
        const url = window.prompt('URL');
        if (url && /^https?:\/\//i.test(url)) {
            editor.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
        }
    };

    const addImage = () => {
        const url = window.prompt('Image URL (https://...)');
        if (url && /^https?:\/\//i.test(url)) {
            editor.chain().focus().setImage({ src: url }).run();
        }
    };

    return (
        <div className="rounded-lg border bg-background">
            <div className="flex flex-wrap items-center gap-1 border-b bg-muted/40 p-1.5">
                <Button type="button" size="sm" variant={editor.isActive('heading', { level: 2 }) ? 'default' : 'ghost'} className="h-7 w-7 p-0" onClick={() => editor.chain().focus().toggleHeading({ level: 2 }).run()}>
                    <Heading2 className="h-3.5 w-3.5" />
                </Button>
                <Button type="button" size="sm" variant={editor.isActive('heading', { level: 3 }) ? 'default' : 'ghost'} className="h-7 w-7 p-0" onClick={() => editor.chain().focus().toggleHeading({ level: 3 }).run()}>
                    <Heading3 className="h-3.5 w-3.5" />
                </Button>
                <Button type="button" size="sm" variant={editor.isActive('bold') ? 'default' : 'ghost'} className="h-7 w-7 p-0" onClick={() => editor.chain().focus().toggleBold().run()}>
                    <Bold className="h-3.5 w-3.5" />
                </Button>
                <Button type="button" size="sm" variant={editor.isActive('italic') ? 'default' : 'ghost'} className="h-7 w-7 p-0" onClick={() => editor.chain().focus().toggleItalic().run()}>
                    <Italic className="h-3.5 w-3.5" />
                </Button>
                <Button type="button" size="sm" variant={editor.isActive('bulletList') ? 'default' : 'ghost'} className="h-7 w-7 p-0" onClick={() => editor.chain().focus().toggleBulletList().run()}>
                    <List className="h-3.5 w-3.5" />
                </Button>
                <Button type="button" size="sm" variant={editor.isActive('orderedList') ? 'default' : 'ghost'} className="h-7 w-7 p-0" onClick={() => editor.chain().focus().toggleOrderedList().run()}>
                    <ListOrdered className="h-3.5 w-3.5" />
                </Button>
                <Button type="button" size="sm" variant={editor.isActive('link') ? 'default' : 'ghost'} className="h-7 w-7 p-0" onClick={addLink}>
                    <LinkIcon className="h-3.5 w-3.5" />
                </Button>
                <Button type="button" size="sm" variant="ghost" className="h-7 w-7 p-0" onClick={addImage}>
                    <ImageIcon className="h-3.5 w-3.5" />
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    className="h-7 w-7 p-0"
                    onClick={() => editor.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run()}
                >
                    <TableIcon className="h-3.5 w-3.5" />
                </Button>
            </div>
            <EditorContent editor={editor} />
        </div>
    );
}
